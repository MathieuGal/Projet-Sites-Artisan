/**
 * ================================================
 * SCRIPT JAVASCRIPT PRINCIPAL
 * ArtisanConnect - Site de mise en relation
 * ================================================
 */

// ================================================
// FONCTIONS UTILITAIRES
// ================================================

/**
 * Échapper le HTML pour éviter les injections XSS
 * @param {string} text - Texte à échapper
 * @returns {string} Texte échappé
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

/**
 * Formater une date pour l'affichage
 * @param {string} dateString - Date au format ISO
 * @returns {string} Date formatée
 */
function formatDate(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diff = now - date;
    const diffDays = Math.floor(diff / (1000 * 60 * 60 * 24));

    if (diffDays === 0) {
        return date.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
    } else if (diffDays === 1) {
        return 'Hier';
    } else if (diffDays < 7) {
        return date.toLocaleDateString('fr-FR', { weekday: 'long' });
    } else {
        return date.toLocaleDateString('fr-FR');
    }
}

// ================================================
// NOTIFICATIONS
// ================================================

/**
 * Afficher une notification
 * @param {string} message - Message à afficher
 * @param {string} type - Type de notification (success, error, info)
 */
function afficherNotification(message, type = 'info') {
    // Supprimer les notifications existantes
    const existantes = document.querySelectorAll('.notification-toast');
    existantes.forEach(n => n.remove());

    // Créer la notification
    const notification = document.createElement('div');
    notification.className = `notification-toast notification-${type}`;
    notification.textContent = message;

    // Ajouter au DOM
    document.body.appendChild(notification);

    // Animation d'entrée
    setTimeout(() => notification.classList.add('visible'), 10);

    // Supprimer après 3 secondes
    setTimeout(() => {
        notification.classList.remove('visible');
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// ================================================
// VÉRIFICATION DES MESSAGES NON LUS
// ================================================

/**
 * Vérifier les messages non lus et mettre à jour l'indicateur
 */
function verifierMessagesNonLus() {
    fetch('api/messages.php?action=non_lus')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.non_lus > 0) {
                // Mettre à jour l'indicateur dans la navigation si besoin
                const navMessagerie = document.querySelector('a[href="messagerie.php"]');
                if (navMessagerie && !navMessagerie.querySelector('.nav-badge')) {
                    const badge = document.createElement('span');
                    badge.className = 'nav-badge';
                    badge.textContent = data.non_lus;
                    navMessagerie.appendChild(badge);
                }
            }
        })
        .catch(error => console.error('Erreur vérification messages:', error));
}

// ================================================
// CONFIRMATION DE SUPPRESSION
// ================================================

/**
 * Demander confirmation avant une action destructive
 * @param {string} message - Message de confirmation
 * @returns {boolean} True si confirmé
 */
function confirmerAction(message) {
    return confirm(message);
}

// ================================================
// INITIALISATION AU CHARGEMENT DE LA PAGE
// ================================================

document.addEventListener('DOMContentLoaded', function() {
    // Vérifier les messages non lus toutes les 30 secondes (si connecté)
    if (document.querySelector('a[href="deconnexion.php"]')) {
        verifierMessagesNonLus();
        setInterval(verifierMessagesNonLus, 30000);
    }

    // Ajouter la classe 'loaded' au body pour les animations
    document.body.classList.add('loaded');
});
