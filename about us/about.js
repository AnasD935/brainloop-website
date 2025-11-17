function flip(card) {
    const gallery = document.querySelector('.team-gallery');

    // Remove active/flipped from all other cards
    document.querySelectorAll('.flip-card').forEach(c => {
        if (c !== card) {
            c.classList.remove('flipped');
            c.classList.remove('active');
        }
    });

    // Toggle this one
    card.classList.toggle('flipped');
    card.classList.toggle('active');

    // Check if any card is flipped
    const anyFlipped = [...document.querySelectorAll('.flip-card')]
        .some(c => c.classList.contains('flipped'));

    if (anyFlipped) {
        gallery.classList.add('active');
    } else {
        gallery.classList.remove('active');
    }
}

