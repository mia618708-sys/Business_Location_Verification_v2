const DEFAULT_URL = 'https://bps-verif-location.pinnhost.my.id' !== '__' + 'API_SERVER_URL' + '__' ? 'https://bps-verif-location.pinnhost.my.id' : 'https://bps-verif-location.pinnhost.my.id';
const SERVER_KEY = 'palu_scraper_server_url';
const TOKEN_KEY = 'palu_scraper_token';
const DEVICE_KEY = 'palu_scraper_device_id';
const USER_KEY = 'palu_scraper_user';
const serverInput = document.getElementById('server-url');
const deviceNameInput = document.getElementById('device-name');
const codeInput = document.getElementById('pairing-code');
const status = document.getElementById('connection-status');

async function initialize() {
  const stored = await chrome.storage.local.get([SERVER_KEY, TOKEN_KEY, DEVICE_KEY, USER_KEY]);
  serverInput.value = stored[SERVER_KEY] || DEFAULT_URL;
  if (!stored[DEVICE_KEY]) await chrome.storage.local.set({ [DEVICE_KEY]: crypto.randomUUID() });
  if (stored[TOKEN_KEY] && stored[USER_KEY]) {
    status.textContent = 'Terhubung sebagai ' + stored[USER_KEY].name;
    status.className = 'status success';
  } else {
    status.textContent = 'Belum terhubung. Buat kode dari Scraper Bridge.';
  }
}

document.getElementById('connect').addEventListener('click', async () => {
  const serverUrl = serverInput.value.trim().replace(/\/+$/, '');
  const code = codeInput.value.trim().toUpperCase();
  const deviceName = deviceNameInput.value.trim() || 'Chrome';
  const stored = await chrome.storage.local.get(DEVICE_KEY);
  status.textContent = 'Menghubungkan…';
  try {
    const response = await fetch(serverUrl + '/api/v1/search-assistant/pairings/exchange', {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
      body: JSON.stringify({ code, device_id: stored[DEVICE_KEY], device_name: deviceName }),
    });
    const json = await response.json();
    if (!response.ok) throw new Error(json.message || 'Pairing gagal.');
    await chrome.storage.local.set({ [SERVER_KEY]: serverUrl, [TOKEN_KEY]: json.data.token, [USER_KEY]: json.data.user });
    codeInput.value = '';
    status.textContent = 'Terhubung sebagai ' + json.data.user.name;
    status.className = 'status success';
  } catch (error) {
    status.textContent = error.message;
    status.className = 'status error';
  }
});

document.getElementById('disconnect').addEventListener('click', async () => {
  await chrome.storage.local.remove([TOKEN_KEY, USER_KEY]);
  status.textContent = 'Token lokal dihapus. Cabut perangkat juga dari Scraper Bridge.';
  status.className = 'status';
});
document.getElementById('open-maps').addEventListener('click', () => chrome.tabs.create({ url: 'https://www.google.com/maps' }));
initialize();
