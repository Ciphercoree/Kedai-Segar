// Keeps a copy of the shop's own files, used only when there is no internet.
// Orders and stock always come from the backend and are never kept here.
const CACHE = "segar-1";

self.addEventListener("install", () => self.skipWaiting());
self.addEventListener("activate", (event) => event.waitUntil((async () => {
  for (const name of await caches.keys()) if (name.startsWith("segar-") && name !== CACHE) await caches.delete(name);
  await clients.claim();
})()));

self.addEventListener("fetch", (event) => {
  const address = new URL(event.request.url);
  if (event.request.method !== "GET" || address.origin !== location.origin || address.pathname.includes("/backend/")) return;
  event.respondWith((async () => {
    const cache = await caches.open(CACHE);
    try {
      const answer = await fetch(event.request);
      if (answer.ok) event.waitUntil(cache.put(event.request, answer.clone()));
      return answer;
    } catch {
      return (await cache.match(event.request, { ignoreSearch: true })) ?? Response.error();
    }
  })());
});
