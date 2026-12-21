const raw = await res.text();
let data;
try {
  data = JSON.parse(raw);
} catch {
  throw new Error(raw.trim() || 'Unable to load dashboard analytics right now.');
}
if (!res.ok || !data.ok) {
  throw new Error(data.error || 'Failed to load dashboard data.');
}