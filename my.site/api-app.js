const API_URL = 'api-news.php';
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

const statusEl = document.getElementById('api-status');
const listEl = document.getElementById('api-list');
const loadBtn = document.getElementById('load-btn');
const createForm = document.getElementById('create-form');
const createBtn = document.getElementById('create-btn');

function setStatus(text) {
    statusEl.textContent = text;
}

// Общий запрос: CSRF для POST, проверка response.ok и JSON
async function request(options = {}) {
    options.headers = options.headers || {};
    if (options.method === 'POST') {
        options.headers['X-CSRF-Token'] = CSRF;
    }

    const response = await fetch(API_URL, options);

    let data;
    try {
        data = await response.json();
    } catch (e) {
        throw new Error(`Сервер вернул не JSON (HTTP ${response.status}).`);
    }

    if (!response.ok) {
        throw new Error(data.error || `Ошибка HTTP ${response.status}`);
    }

    return data;
}

// Отрисовка списка через textContent (без innerHTML)
function renderNews(news) {
    listEl.replaceChildren();

    if (news.length === 0) {
        const p = document.createElement('p');
        p.textContent = 'Новостей пока нет.';
        listEl.appendChild(p);
        return;
    }

    for (const item of news) {
        const article = document.createElement('article');
        article.className = 'card';

        const tag = document.createElement('span');
        tag.className = 'tag';
        tag.textContent = item.sport;
        article.appendChild(tag);

        const h2 = document.createElement('h2');
        h2.textContent = item.title;
        article.appendChild(h2);

        const meta = document.createElement('p');
        meta.className = 'meta';
        meta.textContent = `${item.created_at} · id ${item.id}`;
        article.appendChild(meta);

        const p = document.createElement('p');
        p.textContent = item.content;
        article.appendChild(p);

        const delBtn = document.createElement('button');
        delBtn.type = 'button';
        delBtn.textContent = 'Удалить';
        delBtn.addEventListener('click', async () => {
            if (!confirm(`Удалить новость №${item.id}?`)) return;
            try {
                delBtn.disabled = true;
                setStatus('Удаляем…');
                await request({
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'delete', id: item.id }),
                });
                article.remove();
                setStatus('Новость удалена.');
            } catch (e) {
                setStatus('Ошибка удаления: ' + e.message);
            } finally {
                delBtn.disabled = false;
            }
        });
        article.appendChild(delBtn);

        listEl.appendChild(article);
    }
}

// Загрузка списка
loadBtn.addEventListener('click', async () => {
    try {
        loadBtn.disabled = true;
        setStatus('Загрузка…');
        const data = await request({ method: 'GET' });
        renderNews(data.news);
        setStatus(`Загружено: ${data.news.length}.`);
    } catch (e) {
        setStatus('Ошибка загрузки: ' + e.message);
    } finally {
        loadBtn.disabled = false;
    }
});

// Создание новости (форма есть только у admin)
if (createForm && createBtn) {
    createForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const formData = new FormData(createForm);
        try {
            createBtn.disabled = true;
            setStatus('Сохраняем…');
            await request({
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'create',
                    title: formData.get('title'),
                    content: formData.get('content'),
                    sport: formData.get('sport'),
                }),
            });
            createForm.reset();
            setStatus('Новость сохранена.');

            // Обновляем список после создания
            const fresh = await request({ method: 'GET' });
            renderNews(fresh.news);
        } catch (e) {
            setStatus('Ошибка сохранения: ' + e.message);
        } finally {
            createBtn.disabled = false;
        }
    });
}