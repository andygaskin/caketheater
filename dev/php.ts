import { spawn } from "node:child_process";
import { createInterface } from "node:readline";
import { fileURLToPath } from "node:url";

const publicDir = fileURLToPath(new URL("../public/", import.meta.url));
let server: ReturnType<typeof startPhp> | undefined;

function startPhp() {
  const executable = process.env.CAKETHEATER_PHP || "php";
  // Let the OS allocate a private port so other projects can use their own ports.
  const child = spawn(executable, ["-S", "127.0.0.1:0", "-t", publicDir], {
    windowsHide: true,
    stdio: ["ignore", "ignore", "pipe"],
  });
  const stop = () => {
    child.kill();
  };
  process.once("exit", stop);
  const origin = new Promise<string>((resolve, reject) => {
    const timeout = setTimeout(() => {
      reject(new Error("Timed out starting Cake Theater PHP"));
      stop();
    }, 10000);
    const lines = createInterface({ input: child.stderr });
    lines.on("line", (line) => {
      const match = line.match(
        /Development Server \((http:\/\/127\.0\.0\.1:\d+)\) started/,
      );
      if (match) {
        clearTimeout(timeout);
        resolve(match[1]!);
      } else {
        console.error(line);
      }
    });
    child.once("error", reject);
    child.once("close", () => {
      clearTimeout(timeout);
      process.off("exit", stop);
      if (server?.stop === stop) server = undefined;
      reject(new Error("Cake Theater PHP exited before startup"));
    });
  });
  return { origin, stop };
}

export function localPhpOrigin() {
  server ??= startPhp();
  return server.origin;
}

export function stopLocalPhp() {
  server?.stop();
  server = undefined;
}
