/* Scripts do site da ROS Assessoria (fora do HTML para permitir a Content-Security-Policy sem 'unsafe-inline'). */
const PLAT='https://rosengenharia.nrsst.com';
const WA='https://api.whatsapp.com/send?phone=5522988499578&text=';
const q=s=>document.querySelector(s);
const esc=s=>String(s).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const courseUrl=t=>PLAT+'/?course_title='+encodeURIComponent(t);

/* ---------- dados ---------- */
const ICONS={
 shield:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg>',
 leaf:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 19C5 9 11 4 20 4c0 9-5 15-15 15Z"/><path d="M5 19 13 11"/></svg>',
 cap:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m2 9 10-5 10 5-10 5L2 9Z"/><path d="M6 11v5c3 2 9 2 12 0v-5"/></svg>',
 scale:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3v18M5 21h14M4 7h16"/><path d="m4 7-3 6h6L4 7Zm16 0-3 6h6l-3-6Z"/></svg>'
};
const SERVICES=[
 {id:'sst',icon:'shield',title:'Segurança e Saúde do Trabalho',items:[
   ['Gestão de SST e Medicina do Trabalho','Assessoria contínua, indicadores, inspeções e eSocial SST'],
   ['PGR e inventário de riscos','Programa de Gerenciamento de Riscos conforme NR 1, incluindo riscos psicossociais'],
   ['PCMSO','Programa de Controle Médico de Saúde Ocupacional (NR 7)'],
   ['LTCAT, LIP e laudos técnicos','Insalubridade, periculosidade e condições ambientais de trabalho'],
   ['AET e ergonomia','Análise Ergonômica do Trabalho (NR 17)'],
   ['LID','Para empresas que operam com equipamentos radiológicos']]},
 {id:'amb',icon:'leaf',title:'Meio Ambiente',items:[
   ['Consultoria ambiental','Diagnóstico, gestão de resíduos e programas ambientais'],
   ['Licenciamento ambiental','Enquadramento, estudos e acompanhamento junto ao órgão ambiental'],
   ['Regularização de empresas','Alvarás, licenças e adequação para operar dentro da lei']]},
 {id:'trein',icon:'cap',title:'Treinamentos e capacitações',items:[
   ['Treinamentos in company','Turmas presenciais com prática na sua unidade'],
   ['Cursos EAD de NRs','Formação e reciclagem com certificado e validação online'],
   ['Plano Empresa','Vouchers em lote e acompanhamento de conclusão por funcionário']]},
 {id:'pericia',icon:'scale',title:'Perícia judicial e assistência técnica',items:[
   ['Perícia em SST','Insalubridade, periculosidade e análise de acidentes'],
   ['Assistente técnico','Apoio a empresas e advogados em processos trabalhistas'],
   ['Pareceres técnicos','Análise documental e de conformidade com as NRs']]}
];
const CATS=[
 ['NR · Formação','Cursos completos para quem vai exercer a função',71],
 ['NR · Reciclagem','Atualização periódica exigida pelas normas',72],
 ['RAC · Vale','Requisitos de atividades críticas para fornecedores',73],
 ['Interativos','Comportamento seguro e riscos psicossociais',32],
 ['Administração e negócios','Gestão e rotinas administrativas',34],
 ['Pacote Office','Excel, Word e ferramentas do dia a dia',36]
];
const POSTS=[
 {id:'zql',img:'blog-altura.jpg',alt:'Trabalhadores com cinto de segurança em estrutura metálica industrial',tag:'NR 35',t:'Como calcular a Zona de Queda Livre antes de subir',d:'O cálculo que define se o cinto e o talabarte vão funcionar, com calculadora.',m:'Leitura de 4 min',live:true},
 {id:'pgr',img:'blog-fabrica.jpg',alt:'Equipe conversa sobre segurança no chão de fábrica',tag:'NR 1',t:'Quem precisa ter PGR, e o que mudou com os riscos psicossociais',d:'O que o Gerenciamento de Riscos Ocupacionais exige da sua empresa hoje.',m:'Em breve'},
 {id:'esg',img:'blog-esg.jpg',alt:'Dupla de técnicos com EPI caminha entre painéis solares e a fábrica',tag:'ESG',t:'Segurança como estratégia de crescimento',d:'Conformidade, cultura de prevenção e sustentabilidade como vantagem competitiva.',m:'Em breve'}
];
const TIMELINE=[
 ['Anos 2000','Primeiros canteiros','Início na segurança do trabalho em projetos de construção civil e industriais.'],
 ['2000s a 2020s','Óleo e gás em Macaé','Projetos onshore e offshore em cerca de dez empresas da cadeia de óleo e gás, entre elas a UTC.'],
 ['2021 a 2025','Formação superior','Graduação pela Universidade Cruzeiro do Sul, somando teoria a duas décadas de prática.'],
 ['2024 a 2025','Campanhas offshore','Campanhas de plataformas fixas, semissubmersíveis e floatel.'],
 ['2026','ROS Assessoria','Perito judicial e assistente técnico, e a experiência de campo a serviço das empresas da região.']
];

/* ---------- render estáticos ---------- */
function svcHTML(list,brief){return list.map((s,i)=>`<div class="svc-group${(i===0||i===3)?' dark':''}"><h3><span class="ico">${ICONS[s.icon]}</span>${esc(s.title)}</h3><ul class="svc-list">${s.items.slice(0,brief?3:9).map(i=>`<li><span><b>${esc(i[0])}</b><small>${esc(i[1])}</small></span></li>`).join('')}</ul>${brief?'':`<a class="btn btn-brand btn-sm" style="justify-self:start" href="#contato" data-svc="${esc(s.title)}">Pedir orçamento</a>`}</div>`).join('')}
q('#homeSvc').innerHTML=svcHTML(SERVICES,true);
q('#allSvc').innerHTML=svcHTML(SERVICES,false);
const catHTML=CATS.map((c,i)=>`<a class="cat${i<2?' hot':''}" href="${PLAT}/?course_category=${c[2]}" target="_blank" rel="noopener noreferrer">${i<2?'<span class="badge">Mais procurado</span>':''}<b>${esc(c[0])}</b><span>${esc(c[1])}</span><span class="go">Ver cursos na plataforma →</span></a>`).join('');
q('#homeCats').innerHTML=catHTML;q('#allCats').innerHTML=catHTML;
const postHTML=POSTS.map(p=>`<a class="post" href="${p.live?'#blog':'#blog'}" data-post="${p.live?p.id:''}"><div class="thumb"><img src="img/${p.img}" alt="${esc(p.alt)}" loading="lazy"><span class="tag">${esc(p.tag)}</span></div><div class="body"><span class="meta">${esc(p.m)}</span><h3>${esc(p.t)}</h3><p>${esc(p.d)}</p></div></a>`).join('');
q('#homePosts').innerHTML=postHTML;q('#allPosts').innerHTML=postHTML;
q('#timeline').innerHTML=TIMELINE.map((t,i)=>`<li class="${i===TIMELINE.length-1?'now':''}"><span class="yr">${esc(t[0])}</span><b>${esc(t[1])}</b><p>${esc(t[2])}</p></li>`).join('');
q('#footSoc').innerHTML=q('.topbar .socials').innerHTML;
const svcOpts=['Ainda não sei, quero uma orientação',...SERVICES.map(s=>s.title),'Plano Empresa (treinamento de equipes)','Diagnóstico NR: quero o relatório completo'];
q('#ls').innerHTML=svcOpts.map(o=>`<option>${esc(o)}</option>`).join('');

/* ---------- animação ao rolar ---------- */
const RV='.sec-head,.svc-group,.cat,.post,.stat,.feature,.cta-band,.timeline li,.traj-stats>div,.ct-card,.ct-social,.panel,.hud-card,.courses-head>.btn,.btn-row';
const io='IntersectionObserver' in window?new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target)}}),{rootMargin:'0px 0px -8% 0px'}):null;
function reveal(root){if(!root||!io)return;root.querySelectorAll(RV).forEach(el=>{if(el.classList.contains('rv'))return;const sib=[...el.parentElement.children].filter(c=>c.matches(RV));el.style.setProperty('--d',Math.min(sib.indexOf(el),5)*0.07+'s');el.classList.add('rv');io.observe(el)})}

/* ---------- roteamento ---------- */
let openPost='';
function route(){
  let h=(location.hash||'#inicio').slice(1);
  if(h==='consultoria'){h='servicos';route.jump='consultoria'}
  const page=document.querySelector(`[data-page="${h}"]`)?h:'inicio';
  document.querySelectorAll('[data-page]').forEach(p=>{const on=p.dataset.page===page;const was=!p.hidden;p.hidden=!on;if(on&&!was){p.classList.remove('page-enter');void p.offsetWidth;p.classList.add('page-enter')}});
  reveal(document.querySelector(`[data-page="${page}"]`));
  document.querySelectorAll('nav.main a').forEach(a=>{if(a.getAttribute('href')==='#'+page)a.setAttribute('aria-current','page');else a.removeAttribute('aria-current')});
  if(page==='blog'){q('#postZql').hidden=openPost!=='zql';q('#blogList').hidden=openPost==='zql';}
  if(page!=='blog')openPost='';
  q('#mainNav').classList.remove('open');q('#menuBtn').setAttribute('aria-expanded','false');
  if(route.jump){const el=document.getElementById(route.jump);route.jump='';setTimeout(()=>el&&el.scrollIntoView({behavior:'smooth'}),30)}else window.scrollTo({top:0});
}
addEventListener('hashchange',route);
document.addEventListener('click',e=>{
  const p=e.target.closest('[data-post]');if(p){openPost=p.dataset.post;if(location.hash==='#blog'){e.preventDefault();route()}}
  const s=e.target.closest('[data-svc]');if(s){const v=s.dataset.svc;const opt=[...q('#ls').options].find(o=>o.text===v);if(opt)q('#ls').value=v;}
  const c=e.target.closest('[data-copy]');if(c){const t=c.dataset.copy;const done=()=>{c.textContent='Copiado';setTimeout(()=>c.textContent='Copiar',1500)};try{navigator.clipboard.writeText(t).then(done,()=>{})}catch(_){}}
});
q('#menuBtn').onclick=()=>{const o=q('#mainNav').classList.toggle('open');q('#menuBtn').setAttribute('aria-expanded',o)};

/* ---------- busca de cursos ---------- */
q('#courseSearch').addEventListener('submit',e=>{e.preventDefault();const v=q('#cq').value.trim()||'NR';const u=courseUrl(v);q('#courseSearchOut').innerHTML=`Resultados para “${esc(v)}”: <a href="${u}" target="_blank" rel="noopener noreferrer">abrir na plataforma de cursos →</a>`;});

/* ---------- diagnóstico ---------- */
const SECTORS=[
 ['escritorio','Escritório e serviços administrativos',1,false],
 ['comercio','Comércio e varejo',2,false],
 ['educacao','Educação',2,false],
 ['alimentacao','Bares, restaurantes e alimentação',2,false],
 ['saude','Saúde (clínicas e laboratórios)',3,false],
 ['logistica','Transporte e logística',3,false],
 ['industria','Indústria e metalurgia',3,true],
 ['construcao','Construção civil',3,true],
 ['oleo','Óleo e gás e apoio offshore',4,true],
 ['mineracao','Mineração',4,true]
];
const ACTS=[
 ['altura','Trabalho em altura','NR 35'],['eletr','Eletricidade','NR 10'],['confinado','Espaço confinado','NR 33'],
 ['maquinas','Máquinas e equipamentos','NR 12'],['inflam','Inflamáveis e combustíveis','NR 20'],['caldeira','Caldeiras e vasos de pressão','NR 13'],
 ['carga','Ponte rolante, talha ou empilhadeira','NR 11'],['agentes','Ruído, calor ou produtos químicos','NR 9/15'],['polui','Resíduos, efluentes ou emissões','Ambiental']
];
const HAS=[['pgr','PGR atualizado'],['pcmso','PCMSO'],['ltcat','LTCAT / laudos'],['cipa','CIPA ou representante'],['trein','Treinamentos em dia'],['lic','Licença ambiental']];
q('#sectors').innerHTML=SECTORS.map(s=>`<label class="tile"><input type="radio" name="sector" value="${s[0]}" ${s[0]==='oleo'?'checked':''}><span><b>${esc(s[1])}</b><small class="risk-dots" aria-label="Grau de risco ${s[2]}">${[1,2,3,4].map(i=>`<i class="${i<=s[2]?'on':''}"></i>`).join('')} grau ${s[2]}</small></span></label>`).join('');
const empN=q('#emp'),empR=q('#empR');
empN.addEventListener('input',()=>{empR.value=Math.min(1000,parseInt(empN.value,10)||1)});
empR.addEventListener('input',()=>{empN.value=empR.value});
document.querySelectorAll('.stepper').forEach(b=>b.onclick=()=>{const v=Math.max(1,Math.min(10000,(parseInt(empN.value,10)||1)+ +b.dataset.d*((parseInt(empN.value,10)||1)>=100?10:1)));empN.value=v;empR.value=Math.min(1000,v);diagnose()});
const chip=(name,id,label,sub,checked)=>`<label class="chip"><input type="checkbox" name="${name}" value="${id}" ${checked?'checked':''}><span><i class="tick" aria-hidden="true"></i>${esc(label)}${sub?` <span class="mono">${esc(sub)}</span>`:''}${name==='has'?' <span class="plus">+pts</span>':''}</span></label>`;
q('#acts').innerHTML=ACTS.map(a=>chip('act',a[0],a[1],a[2],['altura','inflam','agentes'].includes(a[0]))).join('');
q('#has').innerHTML=HAS.map(h=>chip('has',h[0],h[1],'',h[0]==='pcmso')).join('');

// NR 5, Quadro I: [limite superior da faixa, [efetivos,suplentes] por grau 1..4]
const CIPA=[[19,[null,null,null,null]],[29,[null,null,[1,1],[1,1]]],[50,[null,null,[1,1],[2,1]]],[80,[null,[1,1],[2,1],[3,2]]],[100,[[1,1],[1,1],[2,1],[3,2]]],[120,[[1,1],[2,1],[2,1],[4,2]]],[140,[[1,1],[2,1],[3,2],[4,3]]],[300,[[1,1],[3,2],[4,2],[5,3]]],[500,[[2,2],[4,3],[5,4],[6,4]]],[1000,[[4,3],[5,4],[6,4],[8,6]]],[2500,[[5,4],[6,5],[8,6],[10,7]]],[5000,[[6,5],[8,6],[10,8],[12,9]]],[10000,[[8,6],[10,8],[12,8],[15,12]]]];
function cipa(n,gr){const row=CIPA.find(r=>n<=r[0])||CIPA[CIPA.length-1];return row[1][gr-1]}
function sesmt(n,gr){const min={1:501,2:501,3:101,4:50}[gr];return n>=min}

function diagnose(){
  const sec=SECTORS.find(s=>s[0]===(document.querySelector('input[name=sector]:checked')||{}).value)||SECTORS[0];const gr=sec[2];
  const n=Math.max(1,Math.min(10000,parseInt(q('#emp').value,10)||1));
  const acts=new Set([...document.querySelectorAll('input[name=act]:checked')].map(i=>i.value));
  const has=new Set([...document.querySelectorAll('input[name=has]:checked')].map(i=>i.value));
  const c=cipa(n,gr);const ses=sesmt(n,gr);
  const docs=[];
  docs.push({k:'pgr',t:'PGR: Programa de Gerenciamento de Riscos',s:'NR 1 · inventário de riscos e plano de ação',crit:true});
  docs.push({k:'pcmso',t:'PCMSO',s:'NR 7 · exames e controle médico',crit:true});
  if(acts.has('agentes')||acts.has('inflam')||gr>=3)docs.push({k:'ltcat',t:'LTCAT e laudos de insalubridade/periculosidade',s:'NR 15 e NR 16 · base para aposentadoria especial e adicionais'});
  docs.push({k:'cipa',t:c?`CIPA: ${c[0]} efetivo${c[0]>1?'s':''} e ${c[1]} suplente${c[1]>1?'s':''} por parte`:'Representante nomeado da CIPA',s:c?'NR 5 · eleição, posse e treinamento':'NR 5 · abaixo do mínimo para constituir CIPA, nomear e treinar 1 representante'});
  const env=sec[3]||acts.has('polui');
  if(env)docs.push({k:'lic',t:'Licenciamento ambiental',s:'Atividade com potencial poluidor: verificar licença e condicionantes'});
  const trein=[['NR 1 · Integração de segurança','Integração']];
  if(c)trein.push(['NR 5 · Treinamento da CIPA','NR 05']);else trein.push(['NR 5 · CIPA nomeado','NR 05']);
  const tmap={altura:['NR 35 · Trabalho em altura','altura'],eletr:['NR 10 · Eletricidade','NR 10'],confinado:['NR 33 · Espaço confinado','NR 33'],maquinas:['NR 12 · Máquinas e equipamentos','NR 12'],inflam:['NR 20 · Inflamáveis e combustíveis','NR 20'],caldeira:['NR 13 · Caldeiras e vasos de pressão','NR 13'],carga:['NR 11 · Movimentação de cargas','NR 11'],agentes:['NR 6 · Uso de EPI','NR 06']};
  acts.forEach(a=>tmap[a]&&trein.push(tmap[a]));
  if(sec[0]==='mineracao')trein.push(['NR 22 · Mineração','NR 22']);
  const req=docs.length+1;const ok=docs.filter(d=>has.has(d.k)).length+(has.has('trein')?1:0);
  const pct=Math.round(ok/req*100);const pend=req-ok+(has.has('trein')?0:trein.length-1);
  const col=pct>=80?'var(--ok)':pct>=50?'var(--warn)':'var(--bad)';
  const R=48,C=2*Math.PI*R;
  const LV=[[0,'Nível 1 · Em risco'],[50,'Nível 2 · Em evolução'],[80,'Nível 3 · Quase lá'],[100,'Nível 4 · Exemplar']];
  const li=LV.reduce((a,l,i)=>pct>=l[0]?i:a,0);const nxt=LV[li+1];
  const need=nxt?Math.max(1,Math.ceil(nxt[0]*req/100)-ok):0;
  const pts=ok*150+(has.size*25)+acts.size*10;
  q('#hudLvl').textContent=LV[li][1];q('#hudLvl').dataset.l=li;
  countUp(q('#hudPts'),pts,' pts');
  q('#xpFill').style.width=pct+'%';q('#xpFill').style.background=col;
  q('#hudNext').textContent=nxt?`Faltam ${need} ${need>1?'itens':'item'} em dia para o ${nxt[1].split(' · ')[0]}`:'Pontuação máxima! Sua empresa está no nível exemplar.';
  const ph={1:true,2:acts.size>0,3:has.size>0};
  document.querySelectorAll('#phases li').forEach(l=>l.classList.toggle('done',ph[l.dataset.p]));
  document.querySelectorAll('#diagForm .step').forEach(st=>st.classList.toggle('done',ph[st.dataset.step]));
  const BADGES=[['pgr','PGR'],['pcmso','PCMSO'],['ltcat','LTCAT'],['cipa','CIPA'],['trein','Treinos'],['lic','Licença']];
  const prev=diagnose.prev||0;diagnose.prev=pct;
  q('#result').innerHTML=`
   <span class="res-h">Resultado para ${esc(sec[1].toLowerCase())} · ${n} funcionário${n>1?'s':''}</span>
   <div class="gauge-row">
     <svg class="gauge" viewBox="0 0 120 120" role="img" aria-label="Conformidade estimada ${pct}%"><circle cx="60" cy="60" r="${R}" fill="none" stroke="var(--line)" stroke-width="12"/><circle id="gArc" cx="60" cy="60" r="${R}" fill="none" stroke="${col}" stroke-width="12" stroke-linecap="round" stroke-dasharray="${C*prev/100} ${C}" transform="rotate(-90 60 60)" style="transition:stroke-dasharray .7s cubic-bezier(.2,.8,.2,1);filter:drop-shadow(0 0 6px ${col})"/><text id="gTxt" x="60" y="58" text-anchor="middle" font-family="Montserrat" font-weight="800" font-size="26" fill="var(--fg)">${prev}%</text><text x="60" y="78" text-anchor="middle" font-family="Inter" font-size="10" fill="var(--muted)">conformidade</text></svg>
     <div style="display:grid;gap:6px"><b style="font:800 1.2rem/1.25 var(--f-display)">${pct>=80?'Boa base, poucos ajustes':pct>=50?'Atenção a pendências importantes':'Risco alto de autuação'}</b><span class="disclaimer">${pend} pendência${pend===1?'':'s'} entre documentos e treinamentos. Cada item abaixo mostra o que fazer.</span></div>
   </div>
   <div style="display:grid;gap:10px"><span class="res-h">Conquistas</span><div class="badges">${BADGES.filter(b=>b[0]!=='lic'||env).map(b=>`<span class="medal ${has.has(b[0])?'got':''}" title="${has.has(b[0])?'Conquistado':'Bloqueado'}"><i aria-hidden="true">${has.has(b[0])?'★':'○'}</i>${b[1]}</span>`).join('')}</div></div>
   <div class="kpis">
     <div class="kpi"><small>Grau de risco</small><b>${gr} de 4</b><div class="risk-scale">${[1,2,3,4].map(i=>`<i class="${i<=gr?'on':''} ${gr>=3&&i<=gr?'hi':''}"></i>`).join('')}</div></div>
     <div class="kpi"><small>CIPA</small><b>${c?`${c[0]}+${c[1]}`:'Nomeado'}</b></div>
     <div class="kpi"><small>SESMT próprio</small><b>${ses?'Obrigatório':'Não exigido'}</b></div>
   </div>
   <div style="display:grid;gap:10px"><span class="res-h">Documentos e programas</span><ul class="items">${docs.map(d=>{const h=has.has(d.k);return `<li><span class="pill ${h?'ok':(d.crit?'crit':'pend')}">${h?'Em dia':(d.crit?'Crítico':'Pendente')}</span><span>${esc(d.t)}<small>${esc(d.s)}</small></span>${h?'<span></span>':`<a href="#contato" data-svc="${d.k==='lic'?'Meio Ambiente':'Segurança e Saúde do Trabalho'}">Resolver</a>`}</li>`}).join('')}</ul></div>
   <div style="display:grid;gap:10px"><span class="res-h">Treinamentos exigidos</span><ul class="items">${trein.map(t=>`<li><span class="pill ${has.has('trein')?'ok':'pend'}">${has.has('trein')?'Em dia':'Verificar'}</span><span>${esc(t[0])}</span><a href="${courseUrl(t[1])}" target="_blank" rel="noopener noreferrer">Ver curso</a></li>`).join('')}</ul></div>
   ${ses?'':'<p class="disclaimer">Sem SESMT próprio obrigatório, a ROS pode atuar como sua assessoria externa de SST.</p>'}`;
  requestAnimationFrame(()=>requestAnimationFrame(()=>{const a=q('#gArc');if(a)a.setAttribute('stroke-dasharray',`${C*pct/100} ${C}`);countUp(q('#gTxt'),pct,'%',prev)}));
  diagnose.last={sector:sec[1],gr,n,pct,level:LV[li][1],pend,c,ses,acts:ACTS.filter(a=>acts.has(a[0])).map(a=>`${a[1]} (${a[2]})`),docs:docs.map(d=>({t:d.t,s:d.s,st:has.has(d.k)?'Em dia':(d.crit?'Crítico':'Pendente')})),trein:trein.map(t=>t[0]),treinOk:has.has('trein')};
  q('#repOk').hidden=true;
}
function countUp(el,to,suf,from){if(!el)return;const f=from!==undefined?from:(parseInt(el.textContent,10)||0);const t0=performance.now(),d=600;cancelAnimationFrame(el._r);const step=n=>{const k=Math.min(1,(n-t0)/d);el.textContent=Math.round(f+(to-f)*(1-Math.pow(1-k,3)))+suf;if(k<1)el._r=requestAnimationFrame(step)};el._r=requestAnimationFrame(step)}
['change','input'].forEach(ev=>q('#diagForm').addEventListener(ev,diagnose));
diagnose();

/* ---------- relatório em PDF (gerado no navegador) ---------- */
function loadPdfLib(){return window.jspdf?Promise.resolve():new Promise((ok,no)=>{const s=document.createElement('script');s.src='js/jspdf.umd.min.js';s.onload=ok;s.onerror=no;document.head.appendChild(s)})}
async function buildReport(d,nome,emp){
  await loadPdfLib();
  const {jsPDF}=window.jspdf;const doc=new jsPDF({unit:'mm',format:'a4'});
  const W=210,M=18,CW=W-2*M;let y=0;
  const G=[6,61,34],LEAF=[119,187,51],INK=[30,40,34],MUT=[100,112,104];
  const stC={'Em dia':[46,140,70],'Crítico':[200,60,50],'Pendente':[205,140,20],'Verificar':[205,140,20]};
  const hoje=new Date().toLocaleDateString('pt-BR');
  const foot=()=>{doc.setDrawColor(220);doc.line(M,284,W-M,284);doc.setFont('helvetica','normal');doc.setFontSize(8);doc.setTextColor(...MUT);doc.text('ROS Assessoria em Meio Ambiente e Segurança do Trabalho · CNPJ 70.042.823/0001-65 · WhatsApp (22) 9 8849-9578 / (22) 9 9800-4548',W/2,289,{align:'center'})};
  const need=h=>{if(y+h>278){foot();doc.addPage();y=20}};
  const h2=t=>{need(26);y+=4;doc.setFont('helvetica','bold');doc.setFontSize(12);doc.setTextColor(...G);doc.text(t.toUpperCase(),M,y);doc.setDrawColor(...LEAF);doc.setLineWidth(.6);doc.line(M,y+2,M+CW,y+2);y+=9};
  const para=(t,sz=10,col=INK,st='normal')=>{doc.setFont('helvetica',st);doc.setFontSize(sz);doc.setTextColor(...col);const ls=doc.splitTextToSize(t,CW);need(ls.length*sz*.45);doc.setFont('helvetica',st);doc.setFontSize(sz);doc.setTextColor(...col);doc.text(ls,M,y);y+=ls.length*sz*.45+2};
  const row=(st,t,sub)=>{doc.setFont('helvetica','bold');doc.setFontSize(10);const ls=doc.splitTextToSize(t,CW-32);doc.setFont('helvetica','normal');doc.setFontSize(8.5);const ss=sub?doc.splitTextToSize(sub,CW-32):[];const h=ls.length*4.6+ss.length*3.9+3;need(h);
    doc.setFillColor(...(stC[st]||MUT));doc.roundedRect(M,y-3.6,26,5.6,2.6,2.6,'F');doc.setFont('helvetica','bold');doc.setFontSize(8);doc.setTextColor(255);doc.text(st,M+13,y,{align:'center'});
    doc.setFontSize(10);doc.setTextColor(...INK);doc.text(ls,M+32,y);let yy=y+ls.length*4.6;if(ss.length){doc.setFont('helvetica','normal');doc.setFontSize(8.5);doc.setTextColor(...MUT);doc.text(ss,M+32,yy-.6);yy+=ss.length*3.9}y=yy+3};
  // capa
  doc.setFillColor(...G);doc.rect(0,0,W,46,'F');doc.setFillColor(...LEAF);doc.rect(0,46,W,1.6,'F');
  doc.setTextColor(...LEAF);doc.setFont('helvetica','bold');doc.setFontSize(9);doc.text('ROS ASSESSORIA · MEIO AMBIENTE E SEGURANÇA DO TRABALHO',M,15);
  doc.setTextColor(255);doc.setFontSize(20);doc.text('Diagnóstico de Conformidade NR',M,28);
  doc.setFont('helvetica','normal');doc.setFontSize(10);doc.setTextColor(210,230,215);doc.text(`Relatório gerado em ${hoje}`+(emp?` para ${emp}`:nome?` para ${nome}`:''),M,37);
  y=60;
  // placar
  const col=d.pct>=80?[46,140,70]:d.pct>=50?[205,140,20]:[200,60,50];
  doc.setFillColor(244,248,243);doc.roundedRect(M,y-6,CW,34,4,4,'F');
  doc.setTextColor(...col);doc.setFont('helvetica','bold');doc.setFontSize(30);doc.text(d.pct+'%',M+8,y+12);
  doc.setFontSize(8.5);doc.setTextColor(...MUT);doc.setFont('helvetica','normal');doc.text('conformidade estimada',M+8,y+19);
  doc.setFont('helvetica','bold');doc.setFontSize(13);doc.setTextColor(...INK);doc.text(d.level,M+62,y+4);
  doc.setFont('helvetica','normal');doc.setFontSize(9.5);doc.setTextColor(...MUT);
  doc.text(doc.splitTextToSize(`${d.sector} · ${d.n} funcionário${d.n>1?'s':''}`,CW-70),M+62,y+11);
  doc.text(`${d.pend} pendência${d.pend===1?'':'s'} entre documentos e treinamentos.`,M+62,y+21);
  y+=38;
  h2('Enquadramento');
  [['Grau de risco',`${d.gr} de 4`],['CIPA',d.c?`${d.c[0]} efetivo${d.c[0]>1?'s':''} e ${d.c[1]} suplente${d.c[1]>1?'s':''} por parte`:'Representante nomeado (abaixo do mínimo para CIPA)'],['SESMT próprio',d.ses?'Obrigatório':'Não exigido']].forEach(([k,v])=>{need(7);doc.setFont('helvetica','bold');doc.setFontSize(10);doc.setTextColor(...MUT);doc.text(k,M,y);doc.setTextColor(...INK);doc.text(v,M+42,y);y+=6.5});
  if(d.acts.length){y+=1;para('Atividades informadas: '+d.acts.join(', ')+'.',9.5,MUT)}
  h2('Documentos e programas');d.docs.forEach(x=>row(x.st,x.t,x.s));
  h2('Treinamentos exigidos');d.trein.forEach(t=>row(d.treinOk?'Em dia':'Verificar',t));
  h2('Próximos passos');
  para('1. Comece pelos itens marcados como Crítico: sem PGR e PCMSO a empresa fica exposta a autuação e a passivo trabalhista.');
  para('2. Confira a validade dos treinamentos de cada função e programe as reciclagens.');
  para(d.ses?'3. Sua empresa precisa de SESMT próprio. A ROS pode apoiar na estruturação e na gestão.':'3. Sem SESMT próprio obrigatório, a ROS pode atuar como sua assessoria externa de SST.');
  need(30);y+=4;doc.setFillColor(...G);doc.roundedRect(M,y,CW,24,4,4,'F');doc.setTextColor(255);doc.setFont('helvetica','bold');doc.setFontSize(12);doc.text('Quer ajuda para resolver as pendências?',M+7,y+9);
  doc.setFont('helvetica','normal');doc.setFontSize(10);doc.setTextColor(...LEAF);doc.text('Fale com Roberto Santos · WhatsApp (22) 9 8849-9578 / (22) 9 9800-4548 · rosassessoria.com.br',M+7,y+17);y+=30;
  para('Estimativa orientativa com base na NR 4, NR 5 e nas NRs de cada atividade. O enquadramento final depende do CNAE e de visita técnica.',8,MUT);
  foot();
  doc.save('Diagnostico-NR-ROS'+(emp?'-'+emp.normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[^\w]+/g,'-').replace(/^-|-$/g,''):'')+'.pdf');
}
function sendLead(data){return fetch('api/lead.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data),keepalive:true}).then(r=>r.json().catch(()=>({ok:false})).then(j=>{if(!j.ok&&r.status===400)throw new Error(j.msg||'Confira os dados.');return j}))}
q('#repForm').addEventListener('submit',async e=>{e.preventDefault();const d=diagnose.last;const btn=e.target.querySelector('button[type=submit]');const err=q('#repErr');
  const nome=q('#rn').value.trim(),emp=q('#rc').value.trim(),mail=q('#re').value.trim(),wpp=q('#rw').value.trim();
  const fail=(m,el)=>{err.textContent=m;err.hidden=false;if(el)el.focus()};
  if(!nome)return fail('Informe seu nome.',q('#rn'));
  if(!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(mail))return fail('Informe um e-mail válido.',q('#re'));
  if(wpp.replace(/\D/g,'').length<10)return fail('Informe o WhatsApp com DDD.',q('#rw'));
  if(!q('#rg').checked)return fail('Marque a autorização de uso dos dados para baixar o relatório.');
  err.hidden=true;btn.disabled=true;const lbl=btn.textContent;btn.textContent='Gerando…';
  try{
    try{await sendLead({tipo:'diagnostico',nome,empresa:emp,email:mail,whatsapp:wpp,consent:true,site:q('#rhp').value,
      diag:{setor:d.sector,func:d.n,grau:d.gr,pct:d.pct,nivel:d.level,cipa:d.c?`${d.c[0]} efetivos + ${d.c[1]} suplentes`:'Representante nomeado',sesmt:d.ses?'Obrigatório':'Não exigido',
        pend:d.docs.filter(x=>x.st!=='Em dia').map(x=>x.t).concat(d.treinOk?[]:['Treinamentos a verificar']),ativ:d.acts}})}
    catch(x){if(x instanceof Error&&x.message&&!/fetch|network/i.test(x.message)){fail(x.message);btn.disabled=false;btn.textContent=lbl;return}}
    await buildReport(d,nome,emp);
    const txt=`Olá, ${nome?'sou '+nome+(emp?' da empresa '+emp:'')+'. ':''}Fiz o Diagnóstico NR no site da ROS.\n• ${d.sector}, ${d.n} funcionários (grau de risco ${d.gr})\n• Resultado: ${d.pct}% de conformidade (${d.level})\n• Pendências: ${d.docs.filter(x=>x.st!=='Em dia').map(x=>x.t.split(':')[0]).join(', ')||'nenhum documento'}${d.treinOk?'':', treinamentos a verificar'}\nGostaria de um orçamento para resolver.`;
    q('#repWa').href=WA+encodeURIComponent(txt);q('#repOk').hidden=false;
  }catch(_){err.textContent='Não conseguimos gerar o PDF agora. Atualize a página e tente de novo.';err.hidden=false}
  btn.disabled=false;btn.textContent=lbl});

/* ---------- ZQL ---------- */
function zql(){const v=['#z1','#z2','#z3','#z4'].map(s=>parseFloat(q(s).value)||0);const t=v.reduce((a,b)=>a+b,0);const free=parseFloat(q('#z5').value)||0;q('#zqlOut').textContent=t.toFixed(2).replace('.',',')+' m';const p=q('#zqlPill');if(free>=t){p.className='pill ok';p.textContent=`Altura livre de ${free.toFixed(1).replace('.',',')} m é suficiente`}else{p.className='pill crit';p.textContent=`Faltam ${(t-free).toFixed(2).replace('.',',')} m: reavaliar a atividade`}}
q('#zql').addEventListener('input',zql);zql();

/* ---------- formulário de contato ---------- */
q('#leadForm').addEventListener('submit',e=>{e.preventDefault();const err=q('#leadErr');
  if(!q('#ln').value.trim()){err.textContent='Informe seu nome.';err.hidden=false;q('#ln').focus();return}
  if(!q('#lw').value.trim()&&!q('#le').value.trim()){err.textContent='Informe um WhatsApp ou e-mail para retornarmos.';err.hidden=false;q('#lw').focus();return}
  if(!q('#lg').checked){err.textContent='Marque a autorização de uso dos dados para enviar.';err.hidden=false;return}
  err.hidden=true;const v=id=>q(id).value.trim();
  const txt=`Olá, sou ${v('#ln')}${v('#lc')?' da empresa '+v('#lc'):''}. Vim pelo site da ROS e quero um orçamento.\n• Serviço: ${v('#ls')}${v('#lm')?'\n• Mensagem: '+v('#lm'):''}${v('#lw')?'\n• WhatsApp: '+v('#lw'):''}${v('#le')?'\n• E-mail: '+v('#le'):''}`;
  const u=WA+encodeURIComponent(txt);q('#leadWa').href=u;window.open(u,'_blank','noopener,noreferrer');q('#leadOk').hidden=false;
  sendLead({tipo:'contato',nome:v('#ln'),empresa:v('#lc'),whatsapp:v('#lw'),email:v('#le'),servico:v('#ls'),mensagem:v('#lm'),consent:true,site:q('#lhp').value}).catch(()=>{});});

/* ---------- assistente Íris ---------- */
const bot=q('#bot'),msgs=q('#msgs');let started=false;let lead=null;
let chain=Promise.resolve();
const botStatus=q('#botStatus');
const wait=ms=>new Promise(r=>setTimeout(r,ms));
const reduceMotion=matchMedia('(prefers-reduced-motion: reduce)').matches;
function put(html,who){const d=document.createElement('div');d.className='msg '+who;d.innerHTML=html;msgs.appendChild(d);msgs.scrollTop=msgs.scrollHeight;return d}
function say(html,who='b'){
  if(who!=='b'){put(html,who);return}
  chain=chain.then(async()=>{
    const len=html.replace(/<[^>]+>/g,'').length;
    const t=put('<span class="dots" aria-label="Íris está digitando"><i></i><i></i><i></i></span>','b typing');
    botStatus.textContent='digitando…';
    await wait(reduceMotion?150:Math.min(2200,550+len*18));
    t.remove();const d=put(html,'b');d.classList.add('msg-in');
    botStatus.textContent='online · responde na hora';
    await wait(180);
  });
}
function quick(opts){chain=chain.then(()=>{const d=document.createElement('div');d.className='quick msg-in';opts.forEach(o=>{const b=document.createElement('button');b.type='button';b.textContent=o;b.onclick=()=>{d.remove();user(o)};d.appendChild(b)});msgs.appendChild(d);msgs.scrollTop=msgs.scrollHeight})}
const MAIN=['Quais serviços vocês fazem?','Preciso de um curso de NR','Minha empresa precisa de CIPA?','Quero um orçamento'];
function toggleBot(open){bot.hidden=!open;q('#botFab').setAttribute('aria-expanded',open);if(open&&!started){started=true;say('Oi! Eu sou a <b>Íris</b>, assistente da ROS Assessoria. Posso explicar nossos serviços, indicar o curso certo ou encaminhar seu orçamento. Como posso ajudar?');quick(MAIN)}if(open)setTimeout(()=>q('#botText').focus(),50)}
q('#botFab').onclick=()=>toggleBot(bot.hidden);q('#botClose').onclick=()=>toggleBot(false);
function user(t){say(esc(t),'u');setTimeout(()=>reply(t),350)}
q('#botIn').addEventListener('submit',e=>{e.preventDefault();const t=q('#botText').value.trim();if(!t)return;q('#botText').value='';user(t)});
const norm=s=>s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g,'');
function reply(raw){const t=norm(raw);
  if(lead){return leadStep(raw)}
  const nr=t.match(/nr\s*-?\s*0?(\d{1,2})/);
  if(nr){const k='NR '+(nr[1].length===1&&nr[1]!=='1'?'0'+nr[1]:nr[1]);const term=nr[1]==='35'?'altura':nr[1]==='1'?'Integração':k;say(`Temos formação e reciclagem de <b>${esc('NR '+nr[1])}</b> na nossa plataforma, com certificado e validação online. <a href="${courseUrl(term)}" target="_blank" rel="noopener noreferrer">Ver cursos de NR ${esc(nr[1])} →</a>`);say('Se for para uma equipe, o Plano Empresa sai mais em conta. Quer que eu monte um orçamento?');return quick(['Quero um orçamento','Outra dúvida'])}
  if(/curso|treinamento|certificad|reciclag/.test(t)){say('Qual norma ou tema você procura? Por exemplo: NR 10, NR 33, NR 35, CIPA. Você também pode navegar pelas <a href="#servicos">categorias de cursos</a>.');return quick(['NR 10','NR 35','NR 33','NR 5 (CIPA)'])}
  if(/cipa|nr\s*5/.test(t)){say('Depende do grau de risco do seu setor e do número de funcionários. Abaixo do mínimo, a empresa nomeia 1 representante treinado. O jeito mais rápido de saber é o <a href="#diagnostico">Diagnóstico NR</a>: leva 2 minutos e já mostra o dimensionamento.');return quick(['Abrir diagnóstico','Quero um orçamento'])}
  if(/diagnost/.test(t)){location.hash='#diagnostico';say('Abri o Diagnóstico NR para você. É só preencher setor, funcionários e atividades.');return}
  if(/servic|fazem|faz o que|consultor/.test(t)){say('Atuamos em quatro frentes:<br>• <b>Segurança do Trabalho</b>: PGR, PCMSO, LTCAT, LID, laudos, AET e gestão de SST<br>• <b>Meio Ambiente</b>: consultoria, licenciamento e regularização<br>• <b>Treinamentos</b>: in company e cursos EAD<br>• <b>Perícia judicial</b> e assistência técnica');return quick(['O que é PGR?','Licenciamento ambiental','Quero um orçamento'])}
  if(/pgr|gerenciamento de riscos/.test(t)){say('O <b>PGR</b> é o Programa de Gerenciamento de Riscos da NR 1: inventário dos riscos de cada função e o plano de ação para controlá-los. Quase toda empresa com empregados precisa ter. Nós elaboramos, implantamos e mantemos atualizado.');return quick(['Quero um orçamento','Outra dúvida'])}
  if(/licen|ambient|residu|efluente/.test(t)){say('Fazemos o enquadramento da atividade, os estudos exigidos e o acompanhamento até a emissão da licença, além da gestão de condicionantes depois. Me conta o ramo da empresa que eu já encaminho para o Roberto.');return quick(['Quero um orçamento'])}
  if(/peric|judicial|processo|advogad/.test(t)){say('O Roberto atua como <b>perito judicial e assistente técnico</b> em insalubridade, periculosidade e acidentes de trabalho. Quer que eu encaminhe seu caso?');return quick(['Quero um orçamento'])}
  if(/orcament|preco|valor|contrat|proposta/.test(t)){lead={step:0,data:{}};return leadStep()}
  if(/abrir diagnost/.test(t)){location.hash='#diagnostico';return}
  if(/outra|duvida|oi|ola|bom dia|boa tarde/.test(t)){say('Claro! Sobre o que você quer saber?');return quick(MAIN)}
  say('Ainda não sei responder isso com segurança, então prefiro passar para a equipe técnica. Quer falar direto com a ROS?');quick(['Quero um orçamento','Quais serviços vocês fazem?'])}
const STEPS=[['nome','Ótimo, vou preparar seu pedido. Qual é o seu nome?'],['empresa','E o nome da empresa?'],['func','Quantos funcionários, mais ou menos?'],['servico','O que você precisa? (ex.: PGR, treinamento de NR 35, licença ambiental)']];
function leadStep(ans){if(ans!==undefined){lead.data[STEPS[lead.step][0]]=ans;lead.step++}
  if(lead.step<STEPS.length){say(STEPS[lead.step][1]);return}
  const d=lead.data;lead=null;
  const txt=`Olá, sou ${d.nome} da empresa ${d.empresa} (${d.func} funcionários). Preciso de: ${d.servico}. Vim pelo site.`;
  say(`Prontinho, ${esc(d.nome)}! Resumo do pedido:<br><b>${esc(d.empresa)}</b> · ${esc(d.func)} funcionários<br>${esc(d.servico)}`);
  say(`<a href="${WA+encodeURIComponent(txt)}" target="_blank" rel="noopener noreferrer">Enviar para o WhatsApp da ROS →</a><br>Se preferir, o número é <span class="mono">(22) 9 8849-9578</span> ou <span class="mono">(22) 9 9800-4548</span>.`);
  quick(['Outra dúvida'])}

/* ---------- cookies (LGPD) ---------- */
const CK='ros-consent-v1';
const ckGet=()=>{try{return localStorage.getItem(CK)}catch(_){return null}};
const ckSet=v=>{try{localStorage.setItem(CK,JSON.stringify({v,at:new Date().toISOString()}))}catch(_){}};
function ckShow(on){q('#cookie').hidden=!on;document.body.classList.toggle('has-cookie',on)}
q('#ckAll').onclick=()=>{ckSet('all');ckShow(false)};
q('#ckNec').onclick=()=>{ckSet('necessary');ckShow(false)};
document.addEventListener('click',e=>{if(e.target.closest('#cookiePrefs,[data-cookie-open]'))ckShow(true)});
if(!ckGet())ckShow(true);

route();
q('#diagForm').addEventListener('submit',e=>e.preventDefault());
