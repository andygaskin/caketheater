// https://nuxt.com/docs/api/configuration/nuxt-config
import { readdirSync } from "node:fs";
import Aura from "@primeuix/themes/aura";
import { createError, defineEventHandler, getRequestIP, getRequestURL, proxyRequest } from "h3";
import blogArchive from "./app/data/blog-archive.json";
import { localPhpOrigin, stopLocalPhp } from "./dev/php";

const blogImageFiles = readdirSync(
  new URL("./public/blog-archive-media/blog_images/", import.meta.url),
  { withFileTypes: true },
)
  .filter((entry) => entry.isFile() && /^news\d+(?:_large)?\.jpg$/.test(entry.name))
  .map((entry) => entry.name);

// Only these API requests may reach the local PHP server.
const localPhpRoutes = new Set([
  "/api/account-session.php",
  "/api/baker-directory.php",
  "/api/baker-profile.php",
  "/api/cake-detail.php",
  "/api/cake-reactions.php",
  "/api/category.php",
  "/api/featured.php",
  "/api/latest.php",
  "/api/leaderboard.php",
  "/api/popular.php",
]);

export default defineNuxtConfig({
  compatibilityDate: "2025-07-15",
  appConfig: { blogImageFiles },
  devtools: { enabled: true },
  devServerHandlers: [{
    handler: defineEventHandler(async (event) => {
      const url = getRequestURL(event);
      // The standalone PHP files under public must never be served as source.
      const path = new URL(decodeURIComponent(url.pathname), url.origin).pathname.toLowerCase();
      if (localPhpRoutes.has(path)) {
        const ip = getRequestIP(event) ?? "";
        if (!["127.0.0.1", "::1", "::ffff:127.0.0.1"].includes(ip)) {
          throw createError({ statusCode: 403 });
        }
        const origin = await localPhpOrigin();
        return proxyRequest(event, `${origin}${path}${url.search}`);
      }
      if (path.startsWith("/api/") && path.includes(".php")) {
        throw createError({ statusCode: 404 });
      }
    }),
  }],
  nitro: {
    // The static build ships the PHP endpoints. Apache uses its own credentials.
    ignore: ["**/api/_db.php", "**/api/_summary-secrets.php"],
    prerender: {
      routes: blogArchive.map(({ slug }) => `/blog-archive/${slug}`),
    },
  },
  modules: ["@nuxt/eslint", "@primevue/nuxt-module"],
  primevue: {
    options: {
      // ripple: true,
      // unstyled: true, // Disables default style injection globally
      theme: {
        preset: Aura,
      },
    },
  },

  app: {
    head: {
      htmlAttrs: {
        lang: "en",
      },
      link: [
        {
          rel: "preconnect",
          href: "https://fonts.googleapis.com",
        },
        {
          rel: "preconnect",
          href: "https://fonts.gstatic.com",
          crossorigin: "",
        },
        {
          rel: "stylesheet",
          href: "https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400..700;1,400..700&display=swap",
        },
      ],
      script: [
        {
          async: true,
          src: "https://www.googletagmanager.com/gtm.js?id=GTM-MKBSJV62",
        },
        {
          innerHTML: `
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
          `,
        },
      ],
    },
    pageTransition: {
      name: "page",
      mode: "out-in", // 'out-in' helps prevent layout jumps
    },
  },
  css: ["primeicons/primeicons.css", "@/assets/css/main.css"],
  hooks: {
    close: stopLocalPhp,
    "pages:extend"(pages) {
      // Reuse the listing component for each clean pagination/sort URL.
      const categoryPage = pages.find((page) =>
        page.file?.replaceAll("\\", "/").endsWith("/categories/[slug].vue"),
      );
      if (!categoryPage) throw new Error("Category listing route not found");
      for (const [name, path] of [
        ["category-page", "/categories/:slug/page/:page"],
        ["category-latest", "/categories/:slug/latest"],
        ["category-latest-page", "/categories/:slug/latest/page/:page"],
      ] as const) {
        pages.push({ name, path, file: categoryPage.file });
      }
    },
  },
  // Static pages plus browser-rendered listings and details.
  routeRules: {
    // SSG ("Static Site Generation" / prerender)
    "/": { prerender: true },
    "/categories/**": { ssr: false, prerender: false },
    "/about": { prerender: true },
    "/advertise": { prerender: true },
    "/contact": { prerender: true },
    "/login": { prerender: true },
    "/account-settings": { prerender: true },
    "/logged-out": { prerender: true },
    "/submit-cake": { prerender: true },
    "/cakes": { ssr: true, prerender: true },
    "/blog-archive": { prerender: true },
    "/tiers": { prerender: true },
    "/tiers/latest": { prerender: true },
    // Apache serves /200.html for these URLs; the browser fetches the data.
    "/cakes/**": { ssr: false, prerender: false },
    "/directory": { ssr: false, prerender: false },
    "/tiers/leaderboard": { ssr: false, prerender: false },
    "/tiers/popular": { ssr: false, prerender: false },
    "/profile/**": { ssr: false, prerender: false },
    "/admin/summaries": { ssr: false, prerender: false },

    //SWR caching  ("Stale-While-Revalidate", show  cached version for x time until revalidating and serving fresh version)
    // "/cakes/**": { swr: 60 * 5 }, //5 minutes
    // "/categories/**": { swr: 60 * 60 }, //1 hour

    // SSR ("Server Side Rendering". For frequently updated content)
    // "/cakes/**": { prerender: false },

    // CSR ("Client Side Rendering")
    // "/baker/**": { ssr: false },
  },
});
