import { createAppConfig } from "@nextcloud/vite-config";
import { readFileSync } from "fs";
import { join, resolve } from "path";
import { build } from "vite";

// Read app id/version from appinfo/info.xml so we can inject them as globals.
// @nextcloud/vue expects top-level `appName` / `appVersion` identifiers; since Vite 7
// no longer emits `rollupOptions.output.intro` into our chunks, inject them via `define`
// to keep document.title and localized app name lookups working.
const infoXml = readFileSync(resolve("appinfo", "info.xml"), "utf8");
const appId = infoXml.match(/<id>([^<]+)<\/id>/i)[1];
const appVersion = infoXml.match(/<version>([^<]+)<\/version>/i)[1];

// Websites load the embed cross-origin with a plain <script src>, so it is a
// classic script of its own, built after every app build (which empties js/).
const embedBuild = (mode, isDev) => ({
  name: "attendance-embed",
  apply: "build",
  async closeBundle() {
    await build({
      configFile: false,
      mode,
      logLevel: "warn",
      build: {
        outDir: "js",
        emptyOutDir: false,
        copyPublicDir: false,
        minify: isDev ? false : "esbuild",
        lib: {
          entry: resolve("src", "embed", "attendance-embed.js"),
          formats: ["iife"],
          name: "AttendanceEmbed",
          fileName: () => "attendance-embed.js",
        },
      },
    });
  },
});

export default (env) => {
  const isDev = env.mode === "development";

  const config = createAppConfig(
    {
      main: resolve(join("src", "main.js")),
      dashboard: resolve(join("src", "dashboard.js")),
      settings: resolve(join("src", "settings.js")),
      personal: resolve(join("src", "personal.js")),
      quickresponse: resolve(join("src", "quickresponse.js")),
      selfcheckin: resolve(join("src", "selfcheckin.js")),
    },
    {
      createEmptyCSSEntryPoints: true,
      extractLicenseInformation: true,
      thirdPartyLicense: false,
      // Skip the extra rollup-plugin-esbuild-minify pass: vite's own esbuild
      // minifier (re-enabled below) produces the same output, while the
      // plugin loudly warns about vendored code it cannot change
      // (duplicate-object-key in fast-xml-parser via webdav) on every build.
      minify: false,
      // Images referenced from the bundle (e.g. `url('../img/app-dark.svg')`
      // in src/dashboard.css) are emitted next to the CSS under css/img/.
      // The default would be img/[name][extname] — the very file the CSS
      // imports, so every build rewrote one of its own inputs and
      // `npm run watch` retriggered itself forever. css/ is build output
      // (gitignored, shipped in the tarball), so nothing tracked is touched.
      assetFileNames: (assetInfo) => {
        const [name] = assetInfo.names;
        if (/\.(png|jpe?g|svg|gif|tiff|bmp|ico)$/i.test(name)) {
          return "css/img/[name][extname]";
        }
        return undefined;
      },
      config: {
        plugins: [embedBuild(env.mode, isDev)],
        define: {
          appName: JSON.stringify(appId),
          appVersion: JSON.stringify(appVersion),
        },
        build: {
          // `minify: false` above also disabled vite's internal minifier —
          // bring it back for production builds.
          minify: isDev ? false : "esbuild",
          // Suppress chunk size warning - Nextcloud apps typically have large chunks
          chunkSizeWarningLimit: 1500,
          rollupOptions: {
            onwarn(warning, warn) {
              // Dependencies ship /*#__PURE__*/ annotations in positions
              // Rollup cannot interpret (@vueuse/core) — not actionable here.
              if (
                warning.code === "INVALID_ANNOTATION" &&
                warning.id?.includes("node_modules")
              ) {
                return;
              }
              warn(warning);
            },
          },
        },
      },
    }
  );

  return typeof config === "function" ? config(env) : config;
};
