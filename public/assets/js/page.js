const profile = JSON.parse(document.getElementById('initial').textContent)
const page = document.getElementById('page')
const library = fetch('assets/icons/phosphor.json').then(response => response.json())

function element(tag, className = '', value = '') {
  const node = document.createElement(tag)
  node.className = className
  node.textContent = value
  return node
}

function icon(name) {
  const [font, glyph] = icons[name] || icons.link
  const symbol = element('i', font, glyph)
  symbol.setAttribute('aria-hidden', 'true')
  return symbol
}

function link(item, className, index) {
  const anchor = element('a', className)
  anchor.dataset.position = index
  if (/^(https?:\/\/|mailto:|tel:)/i.test(item.url)) anchor.href = item.url
  anchor.target = '_blank'
  anchor.rel = 'noopener noreferrer'
  return anchor
}

function isLight(hex) {
  const rgb = hex.slice(1).match(/../g).map(c => parseInt(c,16))
  return rgb[0]*0.299 + rgb[1]*0.587 + rgb[2]*0.114 > 153
}

function render() {
  page.style.setProperty('--bg',profile.background)
  page.classList.toggle('light',isLight(profile.background))
  const cover = element('div','cover')
  cover.style.backgroundImage = 'url("' + profile.cover + '")'
  const column = element('div','column')
  const portrait = element('img','portrait')
  portrait.alt = ''
  portrait.src = profile.portrait
  column.append(portrait, element('h1','',profile.title))
  if (profile.subtitle) column.append(element('p','subtitle',profile.subtitle))
  if (profile.description) column.append(element('p','description',profile.description))

  if (profile.social.length) {
    const row = element('nav','social')
    row.ariaLabel = 'Réseaux et contacts'
    for (const [index,item] of profile.social.entries()) {
      const anchor = link(item,'',index)
      anchor.setAttribute('aria-label',item.title)
      anchor.title = item.title
      anchor.append(icon(item.icon))
      row.append(anchor)
    }
    column.append(row)
  }

  const links = element('div','links')
  for (const [index,item] of profile.links.entries()) {
    const card = link(item,'card',index)
    if (item.color) {
      card.style.setProperty('--accent',item.color)
      card.classList.add('highlight')
    }
    const label = element('span','label')
    label.append(element('strong','',item.title))
    if (item.subtitle) label.append(element('small','',item.subtitle))
    const tile = element('span','tile')
    tile.append(icon(item.icon))
    const arrow = element('span','arrow')
    arrow.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 19 19 5M6 5h13v13"/></svg>'
    card.append(tile,label,arrow)
    links.append(card)
  }
  column.append(links)
  page.replaceChildren(cover,column)
}

let icons
library.then(data => {
  icons = data
  render()
  if (page.closest('aside')) startEditor()
})
