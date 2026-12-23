// Talks to the backend. Every request goes through this one function.
async function api(method, path, body, token) {
  if (location.protocol === "file:") throw new Error("The backend is not running.");
  const options = { method, headers: { "Content-Type": "application/json" }, signal: AbortSignal.timeout(8000) };
  if (body) options.body = JSON.stringify(body);
  if (token) options.headers["X-Order-Token"] = token;

  let answer, data;
  try {
    answer = await fetch("../backend/api.php" + path, options);
    data = await answer.json();
  } catch {
    throw new Error("The shop did not answer. Check your connection and try again.");
  }
  if (!answer.ok) throw Object.assign(new Error(data.message), { status: answer.status });
  return data;
}
