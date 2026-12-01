import archive from "./blog-archive.json";

interface ArchivePost {
  slug: string;
  legacyId?: number;
  headline: string;
  author?: string;
  body: string[];
  mainImage?: string;
  thumbnail?: string;
  imageAlt?: string;
}

export const blogImageDirectory = "/blog-archive-media/blog_images/";

export function useBlogArchive(): ArchivePost[] {
  const imageFiles = new Set(useAppConfig().blogImageFiles);

  return archive.map((post: ArchivePost) => {
    if (!post.legacyId) return post;

    const thumbnail = `news${post.legacyId}.jpg`;
    const mainImage = `news${post.legacyId}_large.jpg`;

    return {
      ...post,
      thumbnail: post.thumbnail ?? (imageFiles.has(thumbnail) ? thumbnail : undefined),
      mainImage: post.mainImage ?? (imageFiles.has(mainImage) ? mainImage : undefined),
    };
  });
}
