// Robust page translator using LibreTranslate (public instance)
// - Batch requests to avoid large payloads
// - Retry with exponential backoff
// - Better error messages and UI safety for users
const Translator = (function(){
  const originals = new Map();
  // limit selector to common textual elements, avoid translating script-generated controls
  const selector = 'h1,h2,h3,h4,h5,h6,p,span,button,td,th,label,li,option,small,strong';
  const BATCH_SIZE = 20;
  const RETRIES = 3;
  const ENDPOINT = 'https://libretranslate.com/translate';
  const scriptSrc = (document.currentScript && document.currentScript.src) || ((document.querySelector && document.querySelector('script[src$="translate.js"]')) ? document.querySelector('script[src$="translate.js"]').src : null);
  const PROXY = scriptSrc ? scriptSrc.replace(/translate\.js(\?.*)?$/,'translate.php') : '/assets/translate.php';
  // Configuration hook: set window.TRANSLATOR_CONFIG = { self_hosted_url, prefer_selfhost, provider:'libre'|'google', google_direct:false }
  const cfg = (window && window.TRANSLATOR_CONFIG) ? window.TRANSLATOR_CONFIG : {};
  const SELF_HOSTED = cfg.self_hosted_url || null;
  const PREFER_SELF = !!cfg.prefer_selfhost;
  const PROVIDER = cfg.provider || 'libre';
  // Build endpoints preference: proxy first, then self-hosted (if preferred), then public
  let ENDPOINTS = [PROXY];
  if (SELF_HOSTED && PREFER_SELF) ENDPOINTS.push(SELF_HOSTED);
  // include public endpoints as fallback
  if (PROVIDER === 'libre') {
    ENDPOINTS.push(ENDPOINT);
  } else if (PROVIDER === 'google') {
    // direct Google usage is not recommended (exposes key). If user set google_direct and key present, allow it
    if (cfg.google_direct && cfg.google_api_key) {
      ENDPOINTS.push('https://translation.googleapis.com/language/translate/v2');
    }
    // always keep public Libre as last resort
    ENDPOINTS.push(ENDPOINT);
  } else {
    ENDPOINTS.push(ENDPOINT);
  }

  function collectNodes() {
    return Array.from(document.querySelectorAll(selector))
      .filter(n => n.children.length === 0 && n.textContent.trim().length > 0 && isVisible(n));
  }

  function isVisible(node){
    try { return !!(node.offsetWidth || node.offsetHeight || node.getClientRects().length); } catch(e){ return false; }
  }

  function storeOriginals(nodes) {
    nodes.forEach(n => { if (!originals.has(n)) originals.set(n, n.innerText); });
  }

  function chunkArray(arr, size){
    const out = [];
    for (let i=0;i<arr.length;i+=size) out.push(arr.slice(i,i+size));
    return out;
  }

  async function fetchWithRetry(body, endpoint){
    let attempt = 0;
    let lastErr = null;
    while(attempt < RETRIES){
      try{
        const resp = await fetch(endpoint, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(body)
        });
        if (!resp.ok){
          const txt = await resp.text().catch(()=>null);
          throw new Error(`HTTP ${resp.status} ${resp.statusText} ${txt||''}`);
        }
        return await resp.json();
      }catch(err){
        lastErr = err;
        attempt++;
        const wait = 500 * Math.pow(2, attempt); // exponential backoff
        await new Promise(r => setTimeout(r, wait));
      }
    }
    throw lastErr;
  }

  async function translateTo(lang) {
    const nodes = collectNodes();
    if (!nodes.length) return;
    storeOriginals(nodes);
    // signal start
    try{ window.TRANSLATOR_BUSY = true; window.dispatchEvent(new CustomEvent('translate:start')); }catch(e){}

    const texts = nodes.map(n => n.innerText.trim());
    const batches = chunkArray(texts, BATCH_SIZE);
    const nodeBatches = chunkArray(nodes, BATCH_SIZE);

    try{
      let allTranslations = [];
      for (let i=0;i<batches.length;i++){
        const q = batches[i];
        const payload = { q: q, source: 'auto', target: lang, format: 'text' };
        // provider hint for proxy: 'google' or 'libre'
        if (PROVIDER === 'google') payload.provider = 'google';
        // include api key if developer set global key (less secure) or config provides it
        if (window && window.LIBRETRANSLATE_API_KEY) payload.api_key = window.LIBRETRANSLATE_API_KEY;
        if (cfg.google_api_key) payload.api_key = cfg.google_api_key;
        let data = null;
        let success = false;
        // try endpoints in order (proxy first, then public)
        for (let ep of ENDPOINTS){
          try{
            data = await fetchWithRetry(payload, ep);
            success = true; break;
          }catch(e){
            // try next endpoint
          }
        }
        if (!success) throw new Error('All translate endpoints failed');
        // normalize response to array of strings
        let translations = [];
        if (Array.isArray(data)) translations = data.map(item => (item.translatedText || item));
        else if (Array.isArray(data.translations)) translations = data.translations.map(t => t.translatedText || t);
        else if (data.translatedText) translations = [data.translatedText];
        else throw new Error('Unexpected translate response');

        // if translations length mismatches, try to combine: sometimes API returns single string
        if (translations.length !== q.length){
          // attempt fallback: if API returned a single string, split by newlines
          if (translations.length === 1 && typeof translations[0] === 'string'){
            const parts = translations[0].split('\n').map(s=>s.trim()).filter(Boolean);
            if (parts.length === q.length) translations = parts;
          }
        }

        if (translations.length !== q.length) throw new Error('Translation count mismatch');
        allTranslations = allTranslations.concat(translations);
      }

      // apply translations
      nodes.forEach((n, i) => { if (allTranslations[i]) n.innerText = allTranslations[i]; });
      try{ window.TRANSLATOR_BUSY = false; window.dispatchEvent(new CustomEvent('translate:end')); }catch(e){}
    }catch(err){
      console.error('Translate error', err);
      // user-friendly handling: restore originals and show message
      if (originals.size) originals.forEach((v,k)=>{ k.innerText = v; });
      try{ window.TRANSLATOR_BUSY = false; window.dispatchEvent(new CustomEvent('translate:error',{detail:{error:err.message||err}})); }catch(e){}
      alert('Gagal menerjemahkan halaman. Periksa koneksi atau coba lagi nanti.');
    }
  }

  function reset() {
    originals.forEach((v, k) => { k.innerText = v; });
    originals.clear();
  }

  return { translateTo, reset };
})();

// helper to be used by onclick handlers
function translatePageTo(lang){ Translator.translateTo(lang); }
function resetTranslation(){ Translator.reset(); }
