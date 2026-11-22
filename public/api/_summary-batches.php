<?php

declare(strict_types=1);

const CT_SUMMARY_BATCH_LOCK = 'caketheater.summary_batches';
const CT_SUMMARY_BATCH_TERMINAL = ['completed', 'failed', 'expired', 'cancelled'];

final class CtSummaryBatchError extends RuntimeException {}

final class CtSummaryOpenAiError extends RuntimeException
{
    public function __construct(public readonly int $httpStatus, string $message)
    {
        parent::__construct($message);
    }
}

function ct_batch_auth_hint(array $error): string
{
    if (($error['code'] ?? '') === 'invalid_api_key') {
        return 'OpenAI reported an invalid API key. Check the key configured on the live server.';
    }

    // OpenAI's raw error can contain credential fragments. Only report known scope names.
    $message = $error['message'] ?? '';
    if (is_string($message) && preg_match('/missing scopes?[ \t]*:[ \t]*([^\r\n]*)/i', $message, $match)) {
        preg_match_all('/\bapi\.(?:files|batch)\.(?:read|write)\b/', $match[1], $scopes);
        if ($scopes[0]) {
            return 'Missing permission: ' . implode(', ', array_unique($scopes[0])) . '.';
        }
    }
    return "Check the key's permissions in its OpenAI project.";
}

function ct_batch_openai(string $key, string $path, string|array|null $body = null): string
{
    $request = curl_init('https://api.openai.com/v1/' . $path);
    $headers = ['Authorization: Bearer ' . $key];
    if (is_string($body)) {
        $headers[] = 'Content-Type: application/json';
    }
    $requestId = '';
    curl_setopt_array($request, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_HEADERFUNCTION => static function ($handle, string $header) use (&$requestId): int {
            if (preg_match('/\Ax-request-id:\s*(req_[a-z0-9]{1,64})\s*\z/i', $header, $match)) {
                $requestId = $match[1];
            }
            return strlen($header);
        },
    ]);
    if ($body !== null) {
        curl_setopt($request, CURLOPT_POST, true);
        curl_setopt($request, CURLOPT_POSTFIELDS, $body);
    }

    $response = curl_exec($request);
    $status = (int)curl_getinfo($request, CURLINFO_RESPONSE_CODE);
    if ($response === false || $status < 200 || $status >= 300) {
        $curlError = curl_errno($request);
        $operation = match (true) {
            $path === 'files' => 'upload the batch file',
            $path === 'batches' => 'create the batch',
            str_starts_with($path, 'files/') => 'download the batch results',
            default => 'check the batch status',
        };
        $reason = $status === 0 ? "cURL $curlError" : "HTTP $status";
        $error = json_decode((string)$response, true)['error'] ?? [];
        $code = $error['code'] ?? null;
        if (is_string($code) && preg_match('/\A[a-z][a-z0-9_]{0,47}\z/', $code)) {
            $reason .= ', ' . $code;
        }
        $message = "Could not $operation with OpenAI ($reason).";
        if (in_array($status, [401, 403], true)) {
            $message .= ' ' . ct_batch_auth_hint(is_array($error) ? $error : []);
        }
        if ($requestId !== '') {
            $message .= " Request ID: $requestId.";
        }
        error_log('Cake Theater: ' . $message);
        throw new CtSummaryOpenAiError($status, $message);
    }
    return $response;
}

function ct_batch_active(mysqli $db): ?array
{
    return $db->query("
        SELECT *, UNIX_TIMESTAMP(created_at) AS created_unix
        FROM ct_summary_batches WHERE finished_at IS NULL ORDER BY id DESC LIMIT 1
    ")->fetch_assoc();
}

function ct_batch_candidates_sql(): string
{
    return "
        FROM cakes c
        JOIN accounts a ON a.ID = c.user_id AND a.active = 1
        WHERE c.active = 1
          AND (c.description IS NULL OR c.description NOT REGEXP '[^[:space:]]')
          AND (c.ct_summary IS NULL OR c.ct_summary NOT REGEXP '[^[:space:]]')
          AND EXISTS (SELECT 1 FROM cake_images ci WHERE ci.cake_id = c.ID AND ci.active = 1)
          AND NOT EXISTS (
              SELECT 1 FROM ct_summary_batch_cakes i
              JOIN ct_summary_batches b ON b.id = i.batch_id
              WHERE i.cake_id = c.ID
                AND NOT (i.status = 'failed' AND b.openai_batch_id IS NULL
                    AND (b.status IN ('upload_failed', 'submission_failed') OR (b.status = 'failed' AND COALESCE(b.message, '') IN (
                        'The batch input could not be uploaded.', 'The batch stopped before submitting to OpenAI.',
                        'OpenAI did not confirm the submission.'
                    ))))
          )
    ";
}

function ct_batch_record_cake(mysqli $db, int $batchId, array $cake, ?string $photo): void
{
    $db->execute_query("
        INSERT INTO ct_summary_batch_cakes (batch_id, cake_id, slug, title, photo, status, message)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ", [
        $batchId, (int)$cake['id'], $cake['slug'], (string)$cake['title'], $photo,
        $photo === null ? 'skipped' : 'pending',
        $photo === null ? 'No usable medium JPEG.' : null,
    ]);
}

function ct_batch_finish(mysqli $db, int $batchId, string $status, ?string $message = null): void
{
    $db->execute_query("
        UPDATE ct_summary_batches SET status = ?, message = ?, finished_at = CURRENT_TIMESTAMP WHERE id = ?
    ", [$status, $message, $batchId]);
}

function ct_batch_fail_pending(mysqli $db, int $batchId, string $message, string $status = 'failed'): void
{
    $db->execute_query("
        UPDATE ct_summary_batch_cakes SET status = 'failed', message = ?
        WHERE batch_id = ? AND status = 'pending'
    ", [$message, $batchId]);
    ct_batch_finish($db, $batchId, $status, $message);
}

function ct_batch_note_submission(mysqli $db, int $batchId, array $remote): void
{
    $remoteId = $remote['id'] ?? '';
    if (!is_string($remoteId) || !preg_match('/\Abatch_[A-Za-z0-9_-]+\z/', $remoteId)) {
        throw new CtSummaryBatchError('OpenAI did not confirm the batch ID. Refresh the batch status.', 502);
    }
    $db->execute_query("
        UPDATE ct_summary_batches SET openai_batch_id = ?, status = 'submitted' WHERE id = ?
    ", [$remoteId, $batchId]);
}

function ct_batch_start(mysqli $db, string $key, int $limit): int
{
    if (ct_batch_active($db) !== null) {
        throw new CtSummaryBatchError('Finish importing the current batch before starting another.', 409);
    }

    $candidates = $db->execute_query(
        'SELECT c.ID AS id, c.slug, c.title, c.description, c.ct_summary, c.cover_image_id '
        . ct_batch_candidates_sql() . ' ORDER BY c.ID ASC LIMIT ?',
        [$limit]
    )->fetch_all(MYSQLI_ASSOC);
    if (!$candidates) {
        throw new CtSummaryBatchError('There are no eligible, unprocessed cakes left.', 409);
    }

    $lines = [];
    $db->begin_transaction();
    try {
        $db->query("INSERT INTO ct_summary_batches (status) VALUES ('preparing')");
        $batchId = (int)$db->insert_id;
        foreach ($candidates as $cake) {
            if (!ct_summary_is_blank($cake['description']) || !ct_summary_is_blank($cake['ct_summary'])) {
                continue;
            }
            $photo = ct_summary_photo($db, $cake);
            ct_batch_record_cake($db, $batchId, $cake, $photo);
            if ($photo === null) {
                continue;
            }
            $tags = array_column(ct_cake_categories($db, (int)$cake['id']), 'name');
            $lines[] = json_encode([
                'custom_id' => 'cake-' . $cake['id'],
                'method' => 'POST',
                'url' => '/v1/responses',
                'body' => ct_summary_request('https://caketheater.com/cake_images/' . $photo . '_medium.jpg', (string)$cake['title'], $tags),
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }

    if (!$lines) {
        ct_batch_finish($db, $batchId, 'completed', 'No usable photos were found for this batch.');
        return $batchId;
    }

    try {
        $file = json_decode(ct_batch_openai($key, 'files', [
            'purpose' => 'batch',
            'file' => new CURLStringFile(implode("\n", $lines) . "\n", 'cake-summaries.jsonl', 'application/jsonl'),
        ]), true, 512, JSON_THROW_ON_ERROR);
        if (!is_string($file['id'] ?? null) || !preg_match('/\Afile-[A-Za-z0-9_-]+\z/', $file['id'])) {
            throw new CtSummaryBatchError('OpenAI did not confirm the batch input file.', 502);
        }
        $db->execute_query("
            UPDATE ct_summary_batches SET input_file_id = ?, status = 'submitting' WHERE id = ?
        ", [$file['id'], $batchId]);
    } catch (CtSummaryOpenAiError $e) {
        ct_batch_fail_pending($db, $batchId, substr($e->getMessage(), 0, 255), 'upload_failed');
        throw $e;
    } catch (Throwable $e) {
        ct_batch_fail_pending($db, $batchId, 'PHP could not prepare or confirm the batch file upload.', 'upload_failed');
        throw $e;
    }

    // Persist the input file ID first so a lost response can be reconciled without resubmitting.
    try {
        $remote = json_decode(ct_batch_openai($key, 'batches', json_encode([
            'input_file_id' => $file['id'],
            'endpoint' => '/v1/responses',
            'completion_window' => '24h',
            'metadata' => ['cake_theater_batch' => (string)$batchId],
        ], JSON_THROW_ON_ERROR)), true, 512, JSON_THROW_ON_ERROR);
    } catch (CtSummaryOpenAiError $e) {
        // A clear rejection is safe to retry. A timeout or server error needs reconciliation.
        if (in_array($e->httpStatus, [400, 401, 403, 404, 413, 415, 422, 429], true)) {
            ct_batch_fail_pending($db, $batchId, substr($e->getMessage(), 0, 255), 'submission_failed');
        }
        throw $e;
    }
    ct_batch_note_submission($db, $batchId, $remote);
    return $batchId;
}

function ct_batch_recover_submission(mysqli $db, string $key, array $batch): ?string
{
    $batchId = (int)$batch['id'];
    if ($batch['input_file_id'] === null) {
        ct_batch_fail_pending($db, $batchId, 'The batch stopped before submitting to OpenAI.', 'upload_failed');
        return null;
    }

    $cursor = null;
    do {
        $page = json_decode(ct_batch_openai($key, 'batches?' . http_build_query([
            'limit' => 100, 'after' => $cursor,
        ])), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($page['data'] ?? null) || !is_bool($page['has_more'] ?? null)) {
            throw new CtSummaryBatchError('OpenAI returned an incomplete batch list. Refresh results to check again.', 502);
        }
        foreach ($page['data'] as $remote) {
            if ($remote['input_file_id'] === $batch['input_file_id']) {
                ct_batch_note_submission($db, $batchId, $remote);
                return $remote['id'];
            }
            if ($remote['created_at'] < (int)$batch['created_unix'] - 60) {
                break 2;
            }
        }
        $cursor = $page['last_id'] ?? null;
    } while ($cursor !== null && !empty($page['has_more']));

    if (time() - (int)$batch['created_unix'] >= 300) {
        ct_batch_fail_pending($db, $batchId, 'The batch did not appear on OpenAI. Its cakes can be batched again.', 'submission_failed');
    }
    return null;
}

function ct_batch_results(string $key, array $remote): array
{
    $results = [];
    foreach (['output_file_id', 'error_file_id'] as $field) {
        $fileId = $remote[$field] ?? null;
        if ($fileId === null) {
            continue;
        }
        if (!is_string($fileId) || !preg_match('/\Afile-[A-Za-z0-9_-]+\z/', $fileId)) {
            throw new CtSummaryBatchError('OpenAI returned an invalid results file ID.', 502);
        }
        try {
            $file = ct_batch_openai($key, 'files/' . $fileId . '/content');
        } catch (CtSummaryOpenAiError $e) {
            if ($e->httpStatus !== 404 && $e->httpStatus !== 410) {
                throw $e;
            }
            // Expired or removed files cannot be imported. Process any remaining file.
            continue;
        }
        foreach (explode("\n", $file) as $line) {
            if (trim($line) === '') {
                continue;
            }
            $record = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
            $results[$record['custom_id']] = $record;
        }
    }
    return $results;
}

function ct_batch_import(mysqli $db, int $batchId, string $status, array $results): void
{
    $db->begin_transaction();
    try {
        $rows = $db->execute_query("
            SELECT i.cake_id, CASE WHEN a.ID IS NOT NULL THEN c.ID END AS id, c.description, c.ct_summary
            FROM ct_summary_batch_cakes i
            LEFT JOIN cakes c ON c.ID = i.cake_id AND c.active = 1
            LEFT JOIN accounts a ON a.ID = c.user_id AND a.active = 1
            WHERE i.batch_id = ? AND i.status = 'pending'
        ", [$batchId]);
        foreach ($rows as $cake) {
            $result = $results['cake-' . $cake['cake_id']] ?? null;
            $summary = ($result['response']['status_code'] ?? null) === 200
                ? ct_summary_text($result['response']['body'] ?? null)
                : null;
            $rowStatus = 'failed';
            $message = $result === null ? 'OpenAI returned no result for this cake.' : 'OpenAI returned no usable summary.';
            if ($cake['id'] === null || !ct_summary_is_blank($cake['description']) || !ct_summary_is_blank($cake['ct_summary'])) {
                $rowStatus = 'skipped';
                $message = 'The cake is unavailable or already has text.';
            } elseif ($summary !== null) {
                try {
                    $saved = ct_summary_save($db, $cake, $summary);
                    $rowStatus = $saved ? 'saved' : 'skipped';
                    $message = $saved ? null : 'The cake changed before import.';
                } catch (mysqli_sql_exception $e) {
                    if (!in_array($e->getCode(), [1366, 1406], true)) {
                        throw $e;
                    }
                    $message = 'The summary would not fit in the database.';
                }
            }
            $db->execute_query("
                UPDATE ct_summary_batch_cakes SET status = ?, message = ? WHERE batch_id = ? AND cake_id = ?
            ", [$rowStatus, $message, $batchId, (int)$cake['cake_id']]);
        }
        ct_batch_finish($db, $batchId, $status);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

function ct_batch_refresh(mysqli $db, string $key): void
{
    $batch = ct_batch_active($db);
    if ($batch === null) {
        return;
    }
    $id = (int)$batch['id'];
    $remoteId = $batch['openai_batch_id'] ?? ct_batch_recover_submission($db, $key, $batch);
    if ($remoteId === null) {
        return;
    }
    $remote = json_decode(ct_batch_openai($key, 'batches/' . $remoteId), true, 512, JSON_THROW_ON_ERROR);
    $status = $remote['status'];
    $processed = (int)($remote['request_counts']['completed'] ?? 0) + (int)($remote['request_counts']['failed'] ?? 0);
    if (in_array($status, CT_SUMMARY_BATCH_TERMINAL, true)) {
        ct_batch_import($db, $id, $status, ct_batch_results($key, $remote));
    } else {
        $db->execute_query('UPDATE ct_summary_batches SET status = ?, completed_requests = ? WHERE id = ?', [$status, $processed, $id]);
    }
}

function ct_batch_revision(array $cake): string
{
    return hash('sha256', serialize([$cake['description'], $cake['ct_summary']]));
}

function ct_batch_state(mysqli $db, int $batchId): array
{
    $eligible = $db->query('SELECT COUNT(*) AS count ' . ct_batch_candidates_sql())->fetch_assoc();
    $batches = $db->query("
        SELECT b.id, b.status, b.message, UNIX_TIMESTAMP(b.created_at) AS created_at,
               b.finished_at IS NULL AS active, b.completed_requests,
               COUNT(i.cake_id) AS total,
               SUM(CASE WHEN i.status = 'saved' THEN 1 ELSE 0 END) AS saved,
               SUM(CASE WHEN i.status = 'failed' THEN 1 ELSE 0 END) AS failed,
               SUM(CASE WHEN i.status = 'skipped' THEN 1 ELSE 0 END) AS skipped
        FROM ct_summary_batches b
        LEFT JOIN ct_summary_batch_cakes i ON i.batch_id = b.id
        GROUP BY b.id, b.status, b.message, b.created_at, b.finished_at, b.completed_requests
        ORDER BY b.id DESC
    ")->fetch_all(MYSQLI_ASSOC);
    foreach ($batches as &$batch) {
        foreach (['id', 'created_at', 'active', 'completed_requests', 'total', 'saved', 'failed', 'skipped'] as $field) {
            $batch[$field] = (int)$batch[$field];
        }
    }
    unset($batch);
    $batchId = $batchId ?: (int)($batches[0]['id'] ?? 0);
    $items = $db->execute_query("
        SELECT i.cake_id, i.slug, i.title, i.photo, i.status, i.message,
               c.description, c.ct_summary, (a.ID IS NOT NULL) AS available
        FROM ct_summary_batch_cakes i
        LEFT JOIN cakes c ON c.ID = i.cake_id AND c.active = 1
        LEFT JOIN accounts a ON a.ID = c.user_id AND a.active = 1
        WHERE i.batch_id = ? ORDER BY i.cake_id
    ", [$batchId])->fetch_all(MYSQLI_ASSOC);
    foreach ($items as &$item) {
        $item['cake_id'] = (int)$item['cake_id'];
        $item['editable'] = (bool)$item['available'] && ct_summary_is_blank($item['description'])
            && ($item['status'] === 'saved' || ($item['status'] === 'failed' && ct_summary_is_blank($item['ct_summary'])));
        $item['revision'] = ct_batch_revision($item);
        unset($item['description'], $item['available']);
    }
    unset($item);
    return ['eligible' => (int)$eligible['count'], 'batches' => $batches, 'batchId' => $batchId, 'items' => $items];
}

function ct_batch_revise(mysqli $db, string $key, string $action, array $input, int $batchId): void
{
    $cakeId = $input['cakeId'] ?? 0;
    if (!is_int($cakeId) || $cakeId < 1) {
        throw new CtSummaryBatchError('Invalid cake ID.', 400);
    }
    $cake = $db->execute_query("
        SELECT c.ID AS id, c.title, c.cover_image_id, c.description, c.ct_summary, i.status
        FROM ct_summary_batch_cakes i
        JOIN cakes c ON c.ID = i.cake_id AND c.active = 1
        JOIN accounts a ON a.ID = c.user_id AND a.active = 1
        WHERE i.batch_id = ? AND i.cake_id = ?
    ", [$batchId, $cakeId])->fetch_assoc();
    if (!$cake || !ct_summary_is_blank($cake['description'])
        || !in_array($cake['status'], ['saved', 'failed'], true)
        || ($cake['status'] === 'failed' && !ct_summary_is_blank($cake['ct_summary']))
        || ($input['revision'] ?? '') !== ct_batch_revision($cake)) {
        throw new CtSummaryBatchError('This cake changed or is no longer eligible. Refresh the list.', 409);
    }

    if ($action === 'batch_regenerate') {
        $tags = array_column(ct_cake_categories($db, $cakeId), 'name');
        $summary = ct_summary_generate($key, ct_summary_image($db, $cake), (string)$cake['title'], $tags);
    } else {
        $summary = $input['summary'] ?? null;
        if (!is_string($summary) || !ct_summary_is_valid($summary)) {
            throw new CtSummaryBatchError('Enter a summary under 100 words.', 422);
        }
        $summary = trim($summary);
    }

    $db->begin_transaction();
    try {
        if (!ct_summary_save($db, $cake, $summary)) {
            throw new CtSummaryBatchError('This cake changed before saving. Refresh the list.', 409);
        }
        $db->execute_query("
            UPDATE ct_summary_batch_cakes SET status = 'saved', message = NULL WHERE batch_id = ? AND cake_id = ?
        ", [$batchId, $cakeId]);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

function ct_summary_batch_action(mysqli $db, string $action, array $input, string $key): void
{
    $batchId = $input['batchId'] ?? 0;
    if (!is_int($batchId) || $batchId < 0) {
        ct_json(['error' => 'Invalid batch ID.'], 400);
    }
    try {
        if (in_array($action, ['batch_start', 'batch_refresh', 'batch_regenerate'], true)
            && ($key === '' || !function_exists('curl_init'))) {
            throw new CtSummaryBatchError('OpenAI is not configured for PHP on this server.', 503);
        }

        switch ($action) {
            case 'batch_start':
            case 'batch_refresh':
                $lock = $db->execute_query('SELECT GET_LOCK(?, 0) AS acquired', [CT_SUMMARY_BATCH_LOCK])->fetch_assoc();
                if ((int)$lock['acquired'] !== 1) {
                    throw new CtSummaryBatchError('Another batch operation is running. Refresh in a moment.', 409);
                }
                try {
                    if ($action === 'batch_start') {
                        $limit = $input['limit'] ?? 20;
                        if (!in_array($limit, [20, 100], true)) {
                            throw new CtSummaryBatchError('Choose 20 or 100 cakes.', 400);
                        }
                        $batchId = ct_batch_start($db, $key, $limit);
                    } else {
                        ct_batch_refresh($db, $key);
                    }
                } finally {
                    $db->execute_query('SELECT RELEASE_LOCK(?)', [CT_SUMMARY_BATCH_LOCK]);
                }
                break;
            case 'batch_edit':
            case 'batch_regenerate':
                ct_batch_revise($db, $key, $action, $input, $batchId);
                break;
            case 'batch_state':
                break;
            default:
                throw new CtSummaryBatchError('Unknown batch action.', 400);
        }
        ct_json(ct_batch_state($db, $batchId));
    } catch (CtSummaryBatchError $e) {
        ct_json(['error' => $e->getMessage()], $e->getCode());
    } catch (CtSummaryOpenAiError $e) {
        ct_json(['error' => $e->getMessage()], 502);
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1146) {
            ct_json(['error' => 'The summary batch tables are missing. Apply deploy/summary-batches.sql first.'], 503);
        }
        throw $e;
    }
}
