function asBytes(value) {
  return Uint8Array.from(atob(value.replace(/-/g,'+').replace(/_/g,'/')),c=>c.charCodeAt(0))
}

function encodeBytes(buffer) {
  return btoa(String.fromCharCode(...new Uint8Array(buffer)))
}

async function authRequest(action, data) {
  const response = await fetch('?admin='+action,{
    method:'POST',
    headers:{'Content-Type':'application/json','X-CSRF':find('meta[name=csrf]').content},
    body:JSON.stringify(data)
  })
  const result = await response.json()
  if (!response.ok) throw new Error(result)
  return result
}

find('#login').onsubmit = async event => {
  event.preventDefault()
  const submit = find('#login button')
  submit.disabled = true
  statusText.textContent = ''
  try {
    if (!window.PublicKeyCredential) throw new Error('Ouvre cette page en HTTPS dans Safari ou un navigateur compatible.')
    const options = await authRequest('options',{code:find('#login input')?.value})
    options.challenge = asBytes(options.challenge)
    if (options.user) options.user.id = asBytes(options.user.id)
    for (const entry of options.allowCredentials || []) entry.id = asBytes(entry.id)
    const key = options.user ?
      await navigator.credentials.create({publicKey:options}) :
      await navigator.credentials.get({publicKey:options})
    const data = {id:encodeBytes(key.rawId)}
    for (const name of ['clientDataJSON','attestationObject','authenticatorData','signature','userHandle']) {
      if (key.response[name]) data[name] = encodeBytes(key.response[name])
    }
    await authRequest('verify',data)
    location.reload()
  } catch (error) {
    statusText.textContent = error.name==='NotAllowedError' ? 'Opération annulée ou expirée. Réessaie.' : error.message
  } finally {
    submit.disabled = false
  }
}
