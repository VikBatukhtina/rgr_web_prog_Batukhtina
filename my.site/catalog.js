document.addEventListener('DOMContentLoaded', () => {
    // 1. Счётчик видимых карточек
    const cards = document.querySelectorAll('.card');
    const counter = document.getElementById('visible-counter');

    function updateCounter() {
        const visible = Array.from(cards).filter(card => card.style.display !== 'none').length;
        if (counter) {
            counter.textContent = visible;
        }
    }

    updateCounter();

    // 2. Кнопка показа/скрытия кратких описаний
    document.querySelectorAll('.toggle-desc').forEach(button => {
        button.addEventListener('click', () => {
            const card = button.closest('.card');
            const desc = card.querySelector('.desc');

            if (desc.style.display === 'none') {
                desc.style.display = '';
                button.textContent = 'Скрыть описание';
            } else {
                desc.style.display = 'none';
                button.textContent = 'Показать описание';
            }
        });
    });
});