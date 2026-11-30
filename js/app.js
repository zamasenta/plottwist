const genres = ["Azione","Avventura","Commedia","Crime","Drama","Fantasy","Horror","Mystery","Romantico","Fantascienza","Thriller","Animazione"];

let movies = [];            // arriva dal database (api/movies.php)
let selectedMovie = null;
let currentList = "favorites";
let currentUser = null;     // null = non loggato
let state = emptyState();   // liste e gusti dell'utente (api/state.php)
let authMode = "login";

const grid = document.getElementById("movieGrid");
const emptyState_ = document.getElementById("emptyState");
const savedGrid = document.getElementById("savedGrid");

function emptyState(){ return {favorites:[],watchlater:[],watched:[],genres:[]}; }

/* ---------- Comunicazione con il backend PHP ---------- */
async function api(url, options = {}){
  const res = await fetch(url, {
    credentials: "same-origin",
    headers: {"Content-Type": "application/json"},
    ...options
  });
  let data = null;
  try { data = await res.json(); } catch {}
  if(!res.ok) throw new Error((data && data.error) || "Errore del server");
  return data;
}

function movieById(id){ return movies.find(m => m.id === Number(id)); }

function posterClass(movie){ return `movie-poster ${movie.color}${movie.poster ? " has-poster" : ""}`; }
function posterStyle(movie){ return movie.poster ? ` style="background-image:url('${movie.poster}')"` : ""; }

function posterText(movie){
  return `<span class="poster-number">${String(movie.id).padStart(2,"0")}</span>
          <div class="poster-content"><span class="mini-label">${movie.type}</span>
          <div class="movie-title">${movie.title}</div><div class="movie-year">${movie.year}</div></div>`;
}

function renderMovies(list = movies){
  grid.innerHTML = "";
  emptyState_.hidden = list.length > 0;
  list.forEach(movie => {
    const card = document.createElement("article");
    card.className = "movie-card";
    card.innerHTML = `
      <div class="${posterClass(movie)}"${posterStyle(movie)}>${posterText(movie)}</div>
      <div class="movie-body">
        <div class="movie-meta"><span class="genre">${movie.genre}</span><span class="rating">★ ${movie.score}</span></div>
        <div class="card-actions">
          <button class="small-action" data-action="favorites" data-id="${movie.id}">♥</button>
          <button class="small-action" data-action="watchlater" data-id="${movie.id}">◷</button>
          <button class="small-action" data-action="watched" data-id="${movie.id}">✓</button>
        </div>
      </div>`;
    card.addEventListener("click", e => {
      if(e.target.closest("button")) return;
      openModal(movie);
    });
    grid.appendChild(card);
  });
  refreshActive();
}

/* ---------- Liste (preferiti, guarda più tardi, già visti) ---------- */
async function toggleList(type, id){
  if(!currentUser){ openAuth("login"); return; }
  const n = Number(id);
  try{
    const res = await api("api/state.php?action=toggle", {
      method: "POST",
      body: JSON.stringify({list: type, movie_id: n})
    });
    const arr = state[type];
    const i = arr.indexOf(n);
    if(res.active && i === -1) arr.push(n);
    else if(!res.active && i !== -1) arr.splice(i, 1);
    updateCounts();
    renderSaved();
  }catch(err){
    alert(err.message);
  }
}

document.addEventListener("click", e => {
  const button = e.target.closest("[data-action]");
  if(button){
    e.stopPropagation();
    toggleList(button.dataset.action, button.dataset.id);
  }
  const quick = e.target.closest("[data-query]");
  if(quick){
    document.getElementById("searchInput").value = quick.dataset.query;
    performSearch(quick.dataset.query);
  }
});

function performSearch(query){
  const q = query.trim().toLowerCase();
  const result = !q ? movies : movies.filter(m =>
    `${m.title} ${m.genre} ${m.cast} ${m.desc}`.toLowerCase().includes(q)
  );
  renderMovies(result);
  document.getElementById("discover").scrollIntoView({behavior:"smooth",block:"start"});
}

document.getElementById("searchForm").addEventListener("submit", e=>{
  e.preventDefault();
  performSearch(document.getElementById("searchInput").value);
});

document.getElementById("shuffleButton").addEventListener("click", ()=>{
  renderMovies([...movies].sort(()=>Math.random()-.5));
});

/* ---------- Modale dettaglio film ---------- */
function openModal(movie){
  selectedMovie = movie;
  const modalPoster = document.getElementById("modalPoster");
  modalPoster.style.backgroundImage = movie.poster ? `url('${movie.poster}')` : "";
  modalPoster.style.backgroundSize = "cover";
  modalPoster.style.backgroundPosition = "center";
  modalPoster.textContent = movie.poster ? "" : movie.title;
  modalPoster.title = movie.title;
  document.getElementById("modalType").textContent = movie.type;
  document.getElementById("modalTitle").textContent = movie.title;
  document.getElementById("modalYear").textContent = movie.year;
  document.getElementById("modalScore").textContent = movie.score;
  document.getElementById("modalGenre").textContent = movie.genre;
  document.getElementById("modalDescription").textContent = movie.desc;
  document.getElementById("modalCast").textContent = movie.cast;
  document.getElementById("modalBackdrop").hidden = false;
  refreshActive();
}

function closeModal(){document.getElementById("modalBackdrop").hidden = true}
document.getElementById("modalClose").addEventListener("click",closeModal);
document.getElementById("modalBackdrop").addEventListener("click",e=>{if(e.target.id==="modalBackdrop")closeModal()});
document.addEventListener("keydown",e=>{if(e.key==="Escape"){closeModal();closeAuth();}});

document.getElementById("modalFavorite").addEventListener("click",()=>{
  if(selectedMovie) toggleList("favorites",selectedMovie.id);
});
document.getElementById("modalWatch").addEventListener("click",()=>{
  if(selectedMovie) toggleList("watchlater",selectedMovie.id);
});
document.getElementById("modalWatched").addEventListener("click",()=>{
  if(selectedMovie) toggleList("watched",selectedMovie.id);
});

function updateCounts(){
  document.getElementById("favoritesCount").textContent=state.favorites.length;
  document.getElementById("watchlaterCount").textContent=state.watchlater.length;
  document.getElementById("watchedCount").textContent=state.watched.length;
  refreshActive();
}

// Evidenzia i pulsanti ♥ ◷ ✓ dei titoli già presenti nelle liste
function refreshActive(){
  document.querySelectorAll("[data-action]").forEach(b=>{
    b.classList.toggle("active", state[b.dataset.action].includes(Number(b.dataset.id)));
  });
  if(selectedMovie){
    [["modalFavorite","favorites"],["modalWatch","watchlater"],["modalWatched","watched"]].forEach(([id,list])=>{
      document.getElementById(id).classList.toggle("active", state[list].includes(selectedMovie.id));
    });
  }
}

function renderSaved(){
  savedGrid.innerHTML="";
  if(!currentUser){
    savedGrid.innerHTML=`<div style="grid-column:1/-1;color:#77758f;padding:35px 0">Accedi o registrati per salvare i tuoi titoli nelle liste.</div>`;
    return;
  }
  const ids=state[currentList];
  if(!ids.length){
    savedGrid.innerHTML=`<div style="grid-column:1/-1;color:#77758f;padding:35px 0">Questa lista è ancora vuota. Esplora il feed e aggiungi qualche titolo.</div>`;
    return;
  }
  ids.map(movieById).filter(Boolean).forEach(movie=>{
    const el=document.createElement("div");
    el.className="saved-card";
    el.innerHTML=`<span class="mini-label">${movie.type}</span><h3>${movie.title}</h3><p>${movie.year} · ${movie.genre}</p><button class="remove-save">Rimuovi</button>`;
    el.querySelector("h3").addEventListener("click",()=>openModal(movie));
    el.querySelector(".remove-save").addEventListener("click",()=>{toggleList(currentList,movie.id)});
    savedGrid.appendChild(el);
  });
}

document.querySelectorAll(".list-tab").forEach(tab=>{
  tab.addEventListener("click",()=>{
    document.querySelectorAll(".list-tab").forEach(t=>t.classList.remove("active"));
    tab.classList.add("active");
    currentList=tab.dataset.list;
    renderSaved();
  });
});

/* ---------- Gusti (generi preferiti) ---------- */
function renderGenres(){
  const box=document.getElementById("genrePicker");
  box.innerHTML="";
  genres.forEach(g=>{
    const b=document.createElement("button");
    b.className="genre-chip"+(state.genres.includes(g)?" selected":"");
    b.textContent=g;
    b.addEventListener("click",()=>{
      b.classList.toggle("selected");
      if(state.genres.includes(g)) state.genres=state.genres.filter(x=>x!==g);
      else state.genres.push(g);
    });
    box.appendChild(b);
  });
}

document.getElementById("saveTastes").addEventListener("click",async ()=>{
  if(!currentUser){ openAuth("login"); return; }
  const btn=document.getElementById("saveTastes");
  try{
    await api("api/state.php?action=genres",{
      method:"POST",
      body:JSON.stringify({genres:state.genres})
    });
    btn.textContent="✓ Gusti salvati";
  }catch(err){
    btn.textContent="Errore, riprova";
  }
  setTimeout(()=>btn.textContent="Salva i miei gusti",1500);
});

/* ---------- Login / registrazione ---------- */
const authBackdrop = document.getElementById("authBackdrop");
const authError = document.getElementById("authError");

function setAuthMode(mode){
  authMode = mode;
  const login = mode === "login";
  document.getElementById("authTitle").textContent = login ? "Accedi" : "Crea un account";
  document.getElementById("authSubmit").textContent = login ? "Accedi" : "Registrati";
  document.getElementById("authSwitchText").textContent = login ? "Non hai un account?" : "Hai già un account?";
  document.getElementById("authSwitch").textContent = login ? "Registrati" : "Accedi";
  document.getElementById("authPassword").autocomplete = login ? "current-password" : "new-password";
  authError.hidden = true;
}

function openAuth(mode = "login"){
  setAuthMode(mode);
  authBackdrop.hidden = false;
  document.getElementById("authUsername").focus();
}
function closeAuth(){ authBackdrop.hidden = true; }

document.getElementById("authClose").addEventListener("click", closeAuth);
authBackdrop.addEventListener("click", e => { if(e.target === authBackdrop) closeAuth(); });
document.getElementById("authSwitch").addEventListener("click", () =>
  setAuthMode(authMode === "login" ? "register" : "login"));

document.getElementById("authForm").addEventListener("submit", async e => {
  e.preventDefault();
  const submit = document.getElementById("authSubmit");
  submit.disabled = true;
  authError.hidden = true;
  try{
    const data = await api(`api/auth.php?action=${authMode}`, {
      method: "POST",
      body: JSON.stringify({
        username: document.getElementById("authUsername").value,
        password: document.getElementById("authPassword").value
      })
    });
    document.getElementById("authForm").reset();
    closeAuth();
    await applyUser(data.user);
  }catch(err){
    authError.textContent = err.message;
    authError.hidden = false;
  }finally{
    submit.disabled = false;
  }
});

document.getElementById("profileButton").addEventListener("click", async () => {
  if(!currentUser){ openAuth("login"); return; }
  if(confirm(`Vuoi uscire dall'account ${currentUser.username}?`)){
    try{ await api("api/auth.php?action=logout", {method:"POST", body:"{}"}); }catch{}
    await applyUser(null);
  }
});

// Aggiorna tutta la pagina in base all'utente (o all'assenza di utente)
async function applyUser(user){
  currentUser = user;
  state = user ? await api("api/state.php") : emptyState();
  const initials = user ? user.username.slice(0,2).toUpperCase() : "👤";
  document.getElementById("profileInitials").textContent = initials;
  document.getElementById("profileAvatar").textContent = initials;
  document.getElementById("profileButton").title = user ? `Account: ${user.username}` : "Accedi";
  updateCounts();
  renderSaved();
  renderGenres();
}

/* ---------- Avvio ---------- */
async function init(){
  try{
    const [list, me] = await Promise.all([
      api("api/movies.php"),
      api("api/auth.php?action=me")
    ]);
    movies = list;
    renderMovies();
    await applyUser(me.user);
  }catch(err){
    grid.innerHTML = `<p style="grid-column:1/-1;color:#ff7b8a">Impossibile caricare i film: ${err.message}. Apri il sito da http://localhost/... (non da file) e controlla che Apache e MySQL siano avviati.</p>`;
  }
}
init();
