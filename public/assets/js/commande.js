'use strict';

const lignes = document.getElementById('lignes-commande');
const ajouter = document.getElementById('ajouter-ligne');

ajouter.hidden = false;
ajouter.addEventListener('click', () => {
    const ligne = lignes.firstElementChild.cloneNode(true);
    const numero = lignes.children.length + 1;
    const produit = ligne.querySelector('select');
    const quantite = ligne.querySelector('input');
    produit.value = '';
    produit.setAttribute('aria-label', 'Produit ' + numero);
    quantite.value = '';
    quantite.setAttribute('aria-label', 'Quantité ' + numero);
    lignes.appendChild(ligne);
    produit.focus();
});
