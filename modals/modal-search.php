<!-- search modal -->
<div class="overlay" id="modal-search" style="z-index: 9999; backdrop-filter: blur(4px);">
  <div class="modal" style="margin-top: 10vh; max-width: 600px; padding: 0; overflow: hidden; background: var(--surface1);">
    <div style="display: flex; align-items: center; padding: 15px 20px; border-bottom: 1px solid var(--surface2);">
      <i class="fas fa-search" style="color: var(--text3); font-size: 1.2rem;"></i>
      <input type="text" id="search-modal-input" placeholder="Rechercher (ex: presence, education...)" style="width: 100%; border: none; background: transparent; padding: 0 15px; color: var(--text1); outline: none; font-size: 1.1rem;" autocomplete="off">
      <kbd style="background:var(--surface3);padding:2px 5px;border-radius:4px;font-size:.7rem;color:var(--text3)">ESC</kbd>
    </div>
    <div class="modal-body" style="padding: 0; max-height: 400px; overflow-y: auto;">
      <ul id="search-results" style="list-style: none; margin: 0; padding: 10px 0;">
        <!-- Results injected here -->
      </ul>
    </div>
  </div>
</div>

<style>
#search-results li {
    padding: 10px 20px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 15px;
    color: var(--text2);
    transition: all 0.2s;
}
#search-results li:hover, #search-results li.active {
    background: var(--surface2);
    color: var(--primary);
}
#search-results li i {
    width: 20px;
    text-align: center;
    font-size: 1.1rem;
}
#search-results li .search-title {
    flex: 1;
    font-size: 1rem;
}
</style>

<script>
const searchPages = [
    { title: 'Tableau de bord', page: 'dashboard', icon: 'fa-home', keywords: ['accueil', 'home', 'statistiques', 'bref'] },
    { title: 'Localisation GPS', page: 'gps', icon: 'fa-map-marked-alt', keywords: ['carte', 'map', 'trajet', 'suivi'] },
    { title: 'Gestion des Bus', page: 'bus', icon: 'fa-bus', keywords: ['vehicule', 'flotte', 'transport'] },
    { title: 'Élèves', page: 'eleves', icon: 'fa-user-graduate', keywords: ['etudiant', 'enfant', 'parent'] },
    { title: 'Chauffeurs', page: 'chauffeurs', icon: 'fa-id-card', keywords: ['conducteur', 'employe'] },
    { title: 'Présence', page: 'presence', icon: 'fa-clipboard-check', keywords: ['appel', 'absence', 'pointage'] },
    { title: 'Alertes', page: 'alertes', icon: 'fa-bell', keywords: ['notification', 'urgence', 'probleme'] },
    { title: 'Accès Chauffeurs', page: 'credentials', icon: 'fa-key', keywords: ['mot de passe', 'login', 'compte'] },
    { title: 'Statistiques', page: 'stats', icon: 'fa-chart-pie', keywords: ['rapport', 'analyse', 'graphe'] },
    { title: 'Paramètres', page: 'settings', icon: 'fa-cog', keywords: ['configuration', 'systeme'] },
    { title: 'Éco-Conduite', page: 'eco', icon: 'fa-leaf', keywords: ['carburant', 'ecologie', 'conduite'] },
    { title: 'Éducation', page: 'education', icon: 'fa-book-open', keywords: ['cours', 'pdf', 'lecon', 'apprentissage'] },
    { title: 'Geofencing', page: 'geofencing', icon: 'fa-draw-polygon', keywords: ['zone', 'limite', 'alerte'] },
    { title: 'Messagerie', page: 'messagerie', icon: 'fa-comments', keywords: ['chat', 'communication', 'message'] },
    { title: 'Quiz', page: 'quiz', icon: 'fa-question-circle', keywords: ['test', 'examen', 'qcm'] },
    { title: 'Résultats Quiz', page: 'quiz_results', icon: 'fa-poll', keywords: ['note', 'score', 'evaluation'] }
];

const modalSearch = document.getElementById('modal-search');
const searchInput = document.getElementById('search-modal-input');
const searchResultsContainer = document.getElementById('search-results');
let searchSelectedIndex = -1;
let currentFilteredPages = [];

function openSearchModal() {
    modalSearch.classList.add('show');
    searchInput.value = '';
    renderSearchResults('');
    setTimeout(() => searchInput.focus(), 100);
}

function closeSearchModal() {
    modalSearch.classList.remove('show');
}

function navigateToPage(page) {
    window.location.href = '?page=' + page;
}

function renderSearchResults(query) {
    query = query.toLowerCase().trim();
    
    if (query === '') {
        currentFilteredPages = searchPages;
    } else {
        currentFilteredPages = searchPages.filter(p => {
            const titleMatch = p.title.toLowerCase().includes(query);
            const pageMatch = p.page.toLowerCase().includes(query);
            const keywordMatch = p.keywords.some(k => k.toLowerCase().includes(query));
            return titleMatch || pageMatch || keywordMatch;
        });
    }

    searchResultsContainer.innerHTML = '';
    searchSelectedIndex = 0;

    if (currentFilteredPages.length === 0) {
        searchResultsContainer.innerHTML = '<li style="justify-content:center; color: var(--text3); cursor:default;">Aucun résultat trouvé</li>';
        return;
    }

    currentFilteredPages.forEach((p, index) => {
        const li = document.createElement('li');
        if (index === 0) li.classList.add('active');
        
        li.innerHTML = `
            <i class="fas ${p.icon}"></i>
            <span class="search-title">${p.title}</span>
            <span style="font-size: 0.7rem; color: var(--text3); background: var(--surface2); padding: 2px 6px; border-radius: 4px;"><kbd style="font-family: inherit;">↵</kbd></span>
        `;
        
        li.addEventListener('click', () => navigateToPage(p.page));
        li.addEventListener('mouseenter', () => {
            document.querySelectorAll('#search-results li').forEach(el => el.classList.remove('active'));
            li.classList.add('active');
            searchSelectedIndex = index;
        });
        
        searchResultsContainer.appendChild(li);
    });
}

searchInput.addEventListener('input', (e) => {
    renderSearchResults(e.target.value);
});

searchInput.addEventListener('keydown', (e) => {
    const items = document.querySelectorAll('#search-results li');
    if (items.length === 0 || currentFilteredPages.length === 0) return;

    if (e.key === 'ArrowDown') {
        e.preventDefault();
        searchSelectedIndex = (searchSelectedIndex + 1) % items.length;
        updateActiveItem(items);
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        searchSelectedIndex = (searchSelectedIndex - 1 + items.length) % items.length;
        updateActiveItem(items);
    } else if (e.key === 'Enter') {
        e.preventDefault();
        if (searchSelectedIndex >= 0 && searchSelectedIndex < currentFilteredPages.length) {
            navigateToPage(currentFilteredPages[searchSelectedIndex].page);
        }
    }
});

function updateActiveItem(items) {
    items.forEach(el => el.classList.remove('active'));
    if (items[searchSelectedIndex]) {
        items[searchSelectedIndex].classList.add('active');
        items[searchSelectedIndex].scrollIntoView({ block: 'nearest' });
    }
}

// Global keyboard shortcuts
document.addEventListener('keydown', (e) => {
    // CMD+K or CTRL+K
    if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
        e.preventDefault();
        openSearchModal();
    }
    // ESC to close
    if (e.key === 'Escape' && modalSearch.classList.contains('show')) {
        closeSearchModal();
    }
});

// Close modal when clicking outside
modalSearch.addEventListener('click', (e) => {
    if (e.target === modalSearch) {
        closeSearchModal();
    }
});
</script>
