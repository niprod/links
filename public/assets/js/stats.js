const report = find('#report')
const numberFormat = new Intl.NumberFormat('fr-FR',{maximumFractionDigits:1})
const format = value => numberFormat.format(value)
function rate(row) {
  return Number(row.visits) ? format(100*row.active/row.visits)+' %' : '—'
}

function chart(days) {
  const panel = element('section','chart')
  panel.append(element('h2','','Activité quotidienne'))
  const graph = element('div','graph')
  const max = Math.max(1,...days.map(day => Math.max(day.views,day.clicks)))
  const step = Math.ceil(days.length / (innerWidth < 650 ? 4 : 12))
  days.forEach((day,index)=>{
    const text = day.date+' · '+day.views+' vues · '+day.clicks+' clics'
    const bar = element('div','bar')
    bar.title = text
    bar.tabIndex = 0
    bar.setAttribute('aria-label',text)
    for (const key of ['views','clicks']) {
      const col = element('div',key)
      col.style.height = 100*day[key]/max+'%'
      bar.append(col)
    }
    if ((days.length-1-index)%step===0) bar.append(element('small','',day.date))
    bar.onfocus = bar.onmouseenter = () => legend.textContent = text
    graph.append(bar)
  })
  const legend = element('span','legend',graph.lastChild.title)
  panel.append(legend,element('span','keys','Vues'),element('span','keys outgoing','Clics'),graph)
  return panel
}

function breakdown(title,headers,rows) {
  const panel = element('section','breakdown')
  panel.append(element('h2','',title))
  if (!rows.length) {
    panel.append(element('p','','Aucune donnée sur cette période.'))
    return panel
  }
  const table = element('table')
  const head = table.createTHead().insertRow()
  for (const header of headers) head.append(element('th','',header))
  const body = table.createTBody()
  for (const values of rows) {
    const row = body.insertRow()
    for (const value of values) row.insertCell().append(value)
  }
  panel.append(table)
  return panel
}

function showReport({totals,sources,targets,links,devices,daily}) {
  const cards = element('div','metrics')
  const figures = [
    ['Visiteurs estimés',format(totals.visitors)],['Visites',format(totals.visits)],
    ['Pages vues',format(totals.views)],['Clics sortants',format(totals.clicks)],
    ['Visites avec clic',rate(totals)]
  ]
  for (const [label,value] of figures) {
    const card = element('div','metric',label)
    card.append(element('strong','',value))
    cards.append(card)
  }
  const views = element('div','split')
  views.append(
    breakdown('Provenances',['Source','Visites','Clics','Avec clic'],sources.map(row =>
      [row.source || 'Direct ou inconnu',format(row.visits),format(row.clicks),rate(row)])),
    breakdown('Appareils',['Type estimé','Vues','Clics'],devices.map(row =>
      [row.device,format(row.views),format(row.clicks)]))
  )
  const destinations = breakdown('Destinations',['Lien','Emplacement','Visiteurs','Clics'],links.map(row=>{
    const title = element('strong','',row.title)
    title.append(element('small','',row.destination))
    return [title,row.placement,format(row.visitors),format(row.clicks)]
  }))
  const paths = breakdown('Trajets',['Provenance','Lien ouvert','Clics'],targets.map(row=>{
    const target = element('span','',row.title)
    target.append(element('small','',row.placement+' · '+row.destination))
    return [row.source || 'Direct ou inconnu',target,format(row.clicks)]
  }))
  report.replaceChildren(cards,chart(daily),views,destinations,paths)
}

let latest = 0
async function refreshReport() {
  const current = ++latest
  report.setAttribute('aria-busy','true')
  try {
    const response = await fetch('?admin=stats&days='+find('#period').value)
    const result = await response.json()
    if (current !== latest) return
    if (!response.ok) throw new Error(result)
    showReport(result)
  } catch (error) {
    if (current===latest) report.textContent = 'Statistiques indisponibles. '+error.message
  } finally {
    if (current===latest) report.removeAttribute('aria-busy')
  }
}

function switchTab(stats) {
  find('#workspace').hidden = stats
  find('#stats').hidden = !stats
  find('#statsTab').setAttribute('aria-pressed',String(stats))
  find('#editTab').setAttribute('aria-pressed',String(!stats))
  if (stats) refreshReport()
}

find('#statsTab').onclick = () => switchTab(true)
find('#editTab').onclick = () => switchTab(false)
find('#period').onchange = find('#refresh').onclick = refreshReport

function buildUrl() {
  const url = new URL('./',location.href)
  const name = find('#origin').value.trim()
  const valid = /^[\p{L}\d_. -]{1,64}$/u.test(name)
  if (valid) url.searchParams.set('utm_source',name)
  find('#tracking').value = valid ? url.href : 'Utilisez des lettres, chiffres, espaces, points, tirets ou _'
  find('#copy').disabled = !valid
  find('#copy').textContent = 'Copier'
}
find('#origin').oninput = buildUrl
find('#copy').onclick = async () => {
  try {
    await navigator.clipboard.writeText(find('#tracking').value)
    find('#copy').textContent = 'Copié !'
  } catch {
    find('#tracking').select()
  }
}
buildUrl()
