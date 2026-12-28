// Seule la page publique charge ce script.
function randomId() {
  const bytes = crypto.getRandomValues(new Uint8Array(16))
  return Array.from(bytes, byte => byte.toString(16).padStart(2,'0')).join('')
}

function browserId() {
  const id = randomId()
  try {
    const key = 'links-visitor'
    const stored = JSON.parse(localStorage.getItem(key))
    if (stored?.expires > Date.now() && /^[a-f0-9]{32}$/.test(stored.id)) return stored.id
    localStorage.setItem(key,JSON.stringify({id,expires:Date.now()+90*86400000}))
  } catch {
    // Si le stockage est bloqué, l’identifiant ne dure que le temps de la page.
  }
  return id
}

function sourceName() {
  const source = new URLSearchParams(location.search).get('utm_source')?.trim()
  if (source && /^[\p{L}\d_. -]{1,64}$/u.test(source)) return source
  if (document.referrer) {
    const referrer = new URL(document.referrer)
    if (referrer.origin !== location.origin) return referrer.hostname.replace(/^www\./,'')
  }
  return ''
}

const visitor = browserId()
const source = sourceName()
const mobile = /Android|iPhone|iPad|Mobile/i.test(navigator.userAgent)
let view
function send(data) {
  fetch('?event', {
    method:'POST',keepalive:true,referrerPolicy:'no-referrer',
    headers:{'Content-Type':'application/json'},
    body:JSON.stringify({visitor,view,source,mobile,...data})
  }).catch(()=>{})
}

function recordView() {
  view = randomId()
  send({})
}
recordView()
window.addEventListener('pageshow',event => {
  if (event.persisted) recordView()
})

function recordClick(event) {
  const anchor = event.target.closest('a[href]')
  if (!anchor || event.button > 1) return
  const group = anchor.closest('.social') ? 'social' : 'links'
  send({group,index:Number(anchor.dataset.position),url:anchor.getAttribute('href')})
}
page.addEventListener('click',recordClick)
page.addEventListener('auxclick',recordClick)
