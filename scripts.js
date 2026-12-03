const headerAvatar = document.getElementById('header-avatar');
const avatar = document.getElementById('avatar');
const displayName = document.getElementById('display-name');
const headerName = document.getElementById('header-name');
const DEFAULT_NAME = 'Arjay Cabusas';
if (displayName) displayName.textContent = DEFAULT_NAME;
if (headerName) headerName.textContent = DEFAULT_NAME;

function tryLoadLocalAvatar(filename){
  const img = new Image();
  img.onload = ()=>{
    if (avatar) avatar.style.background = `url(${filename}) center/cover no-repeat`;
    if (headerAvatar) headerAvatar.style.background = `url(${filename}) center/cover no-repeat`;
    if (avatar) avatar.textContent = '';
    if (headerAvatar) headerAvatar.textContent = '';
  };
  img.onerror = ()=>{};
  img.src = filename;
}

tryLoadLocalAvatar('me.jpg');

const backdrop = document.getElementById('panel-backdrop');
const closePanel = document.getElementById('close-panel');

function openPanel(panelId) {
  if (!backdrop) return;
  backdrop.hidden = false;
  document.querySelectorAll('.panel-content').forEach((panel) => panel.classList.remove('active'));
  const panel = document.getElementById(panelId);
  if (panel) panel.classList.add('active');
}

document.querySelectorAll('[data-panel]').forEach((button) => {
  button.addEventListener('click', () => openPanel(button.dataset.panel));
});
if (closePanel) closePanel.addEventListener('click', () => { backdrop.hidden = true; });
if (backdrop) backdrop.addEventListener('click', (event) => {
  if (event.target === backdrop) backdrop.hidden = true;
});

const params = new URLSearchParams(window.location.search);
if (params.get('login') === 'failed') openPanel('login-panel');
