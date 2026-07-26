(() => {
  'use strict';
  const data = JSON.parse(document.getElementById('app-data').textContent);
  const $ = (id) => document.getElementById(id);
  const messages = $('messages');
  const input = $('promptInput');
  let busy = false;

  const closeSidebar = () => $('sidebar').classList.remove('open');

  const escapeHtml = (value) => String(value).replace(/[&<>"']/g, (char) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
  const renderMarkdown = (source) => {
    const chunks = String(source).split(/(```[\s\S]*?```)/g);
    return chunks.map((chunk) => {
      const match = chunk.match(/^```([^\n]*)\n?([\s\S]*?)```$/);
      if (match) return `<pre><span class="code-label">${escapeHtml(match[1].trim() || 'code')}</span><code>${escapeHtml(match[2].replace(/\n$/, ''))}</code></pre>`;
      let safe = escapeHtml(chunk);
      safe = safe.replace(/`([^`]+)`/g, '<code>$1</code>').replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
      return safe.split(/\n{2,}/).map((p) => `<p>${p.replace(/\n/g, '<br>')}</p>`).join('');
    }).join('');
  };

  function toast(text, error = false) {
    const el = $('toast'); el.textContent = text; el.className = `toast show${error ? ' error' : ''}`;
    clearTimeout(toast.timer); toast.timer = setTimeout(() => el.className = 'toast', 3200);
  }

  function addMessage(role, content, loading = false) {
    $('welcome')?.remove();
    const article = document.createElement('article');
    article.className = `message ${role}`;
    article.innerHTML = `<div class="avatar">${role === 'user' ? 'S' : 'AI'}</div><div><div class="message-head"><strong>${role === 'user' ? 'Siz' : 'Neural Coder'}</strong>${role === 'assistant' && !loading ? '<button class="copy-button" type="button">Kopyala</button>' : ''}</div><div class="message-body">${loading ? '<div class="loading-dots"><span></span><span></span><span></span></div>' : renderMarkdown(content)}</div></div>`;
    if (!loading && role === 'assistant') article.querySelector('.copy-button').addEventListener('click', async () => { await navigator.clipboard.writeText(content); toast('Cevap panoya kopyalandı.'); });
    messages.appendChild(article); messages.scrollTop = messages.scrollHeight;
    return article;
  }

  async function request(payload) {
    const response = await fetch('api.php', {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({...payload, csrf_token:data.csrfToken})});
    const result = await response.json().catch(() => ({ok:false,error:'Sunucudan geçersiz bir cevap alındı.'}));
    if (!response.ok || !result.ok) throw new Error(result.error || 'İşlem başarısız oldu.');
    return result;
  }

  $('saveKeyButton').addEventListener('click', async () => {
    const key = $('apiKey').value.trim();
    try { const result = await request({action:'save_key', api_key:key}); data.hasApiKey = true; $('apiKey').value=''; $('keyStatus').textContent='Anahtar bu oturumda hazır.'; closeSidebar(); toast(result.message); }
    catch (error) { toast(error.message, true); }
  });
  $('toggleKeyButton').addEventListener('click', () => $('apiKey').type = $('apiKey').type === 'password' ? 'text' : 'password');

  $('promptForm').addEventListener('submit', async (event) => {
    event.preventDefault(); if (busy) return;
    const prompt = input.value.trim(); if (!prompt) return;
    if (!data.hasApiKey) { toast('Önce NVIDIA API anahtarınızı kaydedin.', true); return; }
    busy = true; $('sendButton').disabled = true; input.value=''; resizeInput(); addMessage('user', prompt); const loader = addMessage('assistant', '', true);
    try { const result = await request({action:'chat', prompt, model:$('modelSelect').value, language:$('languageSelect').value}); loader.remove(); addMessage('assistant', result.answer); }
    catch (error) { loader.remove(); toast(error.message, true); }
    finally { busy=false; $('sendButton').disabled=false; input.focus(); }
  });

  async function clearHistory() {
    try { await request({action:'clear_history'}); window.location.reload(); } catch (error) { toast(error.message, true); }
  }
  $('clearButton').addEventListener('click', clearHistory); $('newChatButton').addEventListener('click', clearHistory);
  document.querySelectorAll('[data-prompt]').forEach((button) => button.addEventListener('click', () => { input.value=button.dataset.prompt; resizeInput(); input.focus(); }));
  input.addEventListener('keydown', (event) => { if (event.key === 'Enter' && !event.shiftKey) { event.preventDefault(); $('promptForm').requestSubmit(); } });
  const resizeInput = () => { input.style.height='auto'; input.style.height=`${Math.min(input.scrollHeight,180)}px`; }; input.addEventListener('input', resizeInput);

  const savedTheme = localStorage.getItem('theme') || 'light'; document.documentElement.dataset.theme=savedTheme;
  const updateThemeLabel = () => $('themeButton').textContent = document.documentElement.dataset.theme === 'dark' ? '☀ Açık tema' : '☾ Koyu tema'; updateThemeLabel();
  $('themeButton').addEventListener('click', () => { const theme=document.documentElement.dataset.theme === 'dark' ? 'light':'dark'; document.documentElement.dataset.theme=theme; localStorage.setItem('theme',theme); updateThemeLabel(); });
  $('menuButton').addEventListener('click', () => $('sidebar').classList.toggle('open'));
  data.history.forEach((item) => addMessage(item.role, item.content));
})();
