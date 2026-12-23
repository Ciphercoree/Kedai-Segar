// Small helpers for the private orders page. The page also works without them.
const onThisComputer = ["localhost", "127.0.0.1"].includes(location.hostname);
if (location.protocol === "http:" && !onThisComputer) location.protocol = "https:";   // never send the password in the clear

// Show times in this device's own time zone
function showTimes() {
  document.querySelectorAll("time").forEach((t) => {
    t.textContent = new Date(t.dateTime).toLocaleString("en-GB", { day: "numeric", month: "short", hour: "2-digit", minute: "2-digit" });
  });
}
showTimes();

// Ask before cancelling or deleting
document.addEventListener("click", (event) => {
  const question = event.target.dataset?.ask;
  if (question && !confirm(question)) event.preventDefault();
});

// Look for new orders every 20 seconds
const live = document.getElementById("live");
if (live) {
  let before = null;
  setInterval(async () => {
    if (document.hidden || live.contains(document.activeElement)) return;   // do not move a button someone is using
    try {
      const address = new URL(location.href);
      address.searchParams.set("quiet", "1");
      const answer = await fetch(address);
      if (!answer.ok) return;
      const page = new DOMParser().parseFromString(await answer.text(), "text/html");
      const now = page.getElementById("live");
      if (!now) { location.reload(); return; }        // logged out
      if (now.innerHTML === before) return;
      before = now.innerHTML;
      live.innerHTML = now.innerHTML;
      document.title = page.title;
      showTimes();
    } catch { /* no connection: try again next time */ }
  }, 20000);
}
