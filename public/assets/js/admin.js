const find = selector => document.querySelector(selector)
const statusText = find('[role=status]') || find('[role=alert]')

async function request(action, data) {
  statusText.textContent = ''
  try {
    const response = await fetch('?admin='+action, {
      method:'POST',
      headers:{'Content-Type':'application/json','X-CSRF':find('meta[name=csrf]').content},
      body: JSON.stringify(data)
    })
    const result = await response.json()
    if (!response.ok) throw new Error(result)
    if (action === 'save') statusText.textContent = 'Modifications enregistrées'
    else location.reload()
  } catch (error) {
    statusText.textContent = error.message
  }
}

if (find('#login input[autocomplete=current-password]')) {
  find('#login').onsubmit = event => {
    event.preventDefault()
    request('login',{password:find('#login input').value})
  }
}

function button(label, action) {
  const b = element('button','',label)
  b.type = 'button'
  b.onclick = action
  return b
}

function update() {
  render()
  statusText.textContent = 'Modifications en attente'
}

function field(object,key,title,type='text',required=false) {
  const label = element('label','',title)
  const input = element(type==='textarea'?'textarea':'input')
  input.type = type
  input.value = object[key]
  input.required = required
  input.oninput = () => {
    object[key] = input.value
    update()
  }
  label.append(input)
  return label
}

function photo(key,title,max) {
  const label = element('label','',title)
  const input = element('input')
  input.type = 'file'
  input.accept = 'image/jpeg,image/png,image/webp'
  input.onchange = async () => {
    if (!input.files.length) return
    const submit = find('footer button')
    submit.disabled = true
    try {
      const bitmap = await createImageBitmap(input.files[0])
      const scale = Math.min(1,max/Math.max(bitmap.width,bitmap.height))
      const canvas = element('canvas')
      canvas.width = bitmap.width*scale
      canvas.height = bitmap.height*scale
      canvas.getContext('2d').drawImage(bitmap,0,0,canvas.width,canvas.height)
      bitmap.close()
      profile[key] = canvas.toDataURL('image/jpeg',.86)
      update()
    } catch {
      statusText.textContent = 'Image illisible. Essayez un fichier JPG ou PNG.'
    } finally {
      submit.disabled = false
    }
  }
  label.append(input)
  return label
}

const keywords = {photo:'camera',courrier:'envelope',lettre:'envelope',boutique:'storefront',maison:'house',musique:'music',voyage:'airplane',coeur:'heart',lien:'link',téléphone:'phone',panier:'shopping-cart',globe:'globe',site:'globe'}
function chooseIcon(item,trigger) {
  const modal = find('dialog')
  const search = modal.querySelector('input')
  const choices = find('#choices')
  function filter() {
    const query = search.value.toLowerCase().trim()
    const matches = Object.keys(icons).filter(name =>
      name.includes(query) || icons[name][2].toLowerCase().includes(query) || name===keywords[query])
    choices.replaceChildren()
    for (const name of matches) {
      const option = button('',()=>{
        item.icon = name
        trigger.replaceChildren(icon(name))
        modal.close()
        update()
      })
      option.title = icons[name][2]
      option.setAttribute('aria-label',option.title)
      option.append(icon(name))
      choices.append(option)
    }
    if (!matches.length) choices.textContent = 'Aucun résultat'
    choices.scrollTop = 0
  }
  search.value = ''
  search.oninput = filter
  modal.querySelector('.close').onclick = () => modal.close()
  modal.showModal()
  search.focus()
  filter()
}

function list(group) {
  const entries = profile[group]
  const container = document.getElementById(group)
  const social = group==='social'
  container.replaceChildren()
  entries.forEach((item,index) => {
    const row = element('div','entry')
    const controls = element('div','controls')
    const picker = button('',()=>chooseIcon(item,picker))
    picker.append(icon(item.icon))
    picker.setAttribute('aria-label','Choisir une icône')
    const move = offset => {
      entries.splice(index,1)
      entries.splice(index+offset,0,item)
      list(group)
      update()
    }
    const up = button('↑',()=>move(-1))
    up.disabled = index===0
    up.title = 'Monter'
    const down = button('↓',()=>move(1))
    down.disabled = index===entries.length-1
    down.title = 'Descendre'
    const remove = button('Supprimer',()=>{
      entries.splice(index,1)
      list(group)
      update()
    })
    controls.append(picker,up,down,remove)
    row.append(controls,field(item,'title',social?'Nom accessible':'Titre','text',true),
      field(item,'url','Adresse (https://, mailto: ou tel:)','url',true))
    if (!social) {
      row.append(field(item,'subtitle','Sous-titre'))
      const highlight = element('label','toggle','Surbrillance')
      const toggle = element('input')
      toggle.type = 'checkbox'
      toggle.checked = Boolean(item.color)
      const color = element('input')
      color.type = 'color'
      color.value = item.color || '#ffab82'
      color.disabled = !toggle.checked
      toggle.onchange = color.oninput = () => {
        color.disabled = !toggle.checked
        item.color = toggle.checked ? color.value : ''
        update()
      }
      highlight.prepend(toggle)
      highlight.append(color)
      row.append(highlight)
    }
    container.append(row)
  })
  container.append(button(social?'+ Ajouter une icône':'+ Ajouter un bouton',()=>{
    const item = {title:'',url:'',icon:social?'instagram-logo':'link'}
    if (!social) Object.assign(item,{subtitle:'',color:''})
    entries.push(item)
    list(group)
    update()
    container.querySelector('.entry:last-of-type input').focus()
  }))
}

function startEditor() {
  find('#fields').append(field(profile,'title','Titre','text',true),
    field(profile,'subtitle','Sous-titre'), field(profile,'description','Description','textarea'),
    photo('portrait','Photo de profil',600),photo('cover','Photo de fond',2200),
    field(profile,'background','Couleur de fond','color'))
  list('social')
  list('links')
  find('#logout').onclick = () => request('logout',{})
  find('#editor').onsubmit = async event => {
    event.preventDefault()
    const submit = find('footer button')
    submit.disabled = true
    await request('save',profile)
    submit.disabled = false
  }
}
