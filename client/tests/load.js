import { createServer } from "vite";
import { fileURLToPath } from "node:url";

/** The browser backend, loaded the way Vite loads it, so its JSON imports work in Node. */
export async function loadPreview() {
  const server = await createServer({
    root: fileURLToPath(new URL("..", import.meta.url)),
    configFile: false,
    logLevel: "error",
    server: { middlewareMode: true, hmr: false, ws: false },
    optimizeDeps: { noDiscovery: true },
  });
  const { previewRequest } = await server.ssrLoadModule("/src/preview/backend.js");

  return {
    get: (path) => previewRequest(path),
    post: (path, body) => previewRequest(path, { method: "POST", body }),
    patch: (path, body) => previewRequest(path, { method: "PATCH", body }),
    remove: (path) => previewRequest(path, { method: "DELETE" }),
    close: () => server.close(),
  };
}
