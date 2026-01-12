document.addEventListener('DOMContentLoaded', function () {
    // Check if we have data
    if (!BulletinData || !BulletinData.posts) return;

    // Target the label
    const label = document.querySelector('.acf-label label[for="acf-field_67a49ebe60936"]');
    if (!label) return;

    // Create container
    const container = document.createElement('div');
    container.className = 'acf-bulletin-list';

    // Loop through posts
    BulletinData.posts.forEach(item => {
        const p = document.createElement('p');
        p.textContent = item.title + (item.acf_value ? ' – ' + item.acf_value : '');
        container.appendChild(p);
    });

    // Insert after label
    label.parentNode.insertAdjacentElement('afterend', container);
});