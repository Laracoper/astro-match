<script setup>
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Star, Sparkles, Lock, CheckCircle } from 'lucide-vue-next';
import { Z_DATA, N_INFO } from '../utils/astroData';
import axios from 'axios';
import { DESTINY_CARDS } from '../utils/astroData';

const name = ref('');
const birthDate = ref('');
const result = ref(null);
const orderId = ref(null);
const showPayment = ref(false);
const isChecking = ref(false);
const showDestinyCard = ref(false);
const currentCard = ref(null);

// Локальный расчет (бесплатный первый шаг)
const calculateFirstTime = () => {
    const date = new Date(birthDate.value);
    const mmdd = (date.getMonth() + 1) * 100 + date.getDate();
    const sign = [...Z_DATA].reverse().find(s => mmdd >= s.range) || Z_DATA[0];

    let sum = birthDate.value.replace(/\D/g, '').split('').reduce((a, b) => a + Number(b), 0);
    while (sum > 9 && sum !== 11 && sum !== 22) {
        sum = sum.toString().split('').reduce((a, b) => a + Number(b), 0);
    }

    result.value = { sign, lifePath: sum, numText: N_INFO[sum] };
};

// Создание заказа через Laravel
const handleNewCalculationRequest = async () => {
    try {
        // Добавляем заголовок X-Requested-With, чтобы Laravel понял, что это AJAX
        const response = await axios.post('/api/order', {
            name: name.value,
            birthDate: birthDate.value
        }, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });

        orderId.value = response.data.orderId;
        showPayment.value = true;
    } catch (e) {
        console.error(e); // Выведет реальную ошибку в консоль F12
        alert('Ошибка сервера: ' + (e.response?.data?.message || 'Попробуйте позже'));
    }
};




const verifyPayment = async () => {
    isChecking.value = true;
    try {
        const response = await axios.get(`/api/check/${orderId.value}`);

        if (response.data.status === true) {
            // Рассчитываем карту на основе числа пути из текущего результата
            currentCard.value = DESTINY_CARDS[result.value.lifePath];

            showPayment.value = false;
            showDestinyCard.value = true; // Открываем экран с картой!
        } else {
            alert('Платеж пока не найден. Попробуйте через минуту.');
        }
    } catch (e) {
        alert('Ошибка связи с сервером');
    } finally {
        isChecking.value = false;
    }
};

const closeAll = () => {
    showDestinyCard.value = false;
    result.value = null;
    name.value = '';
    birthDate.value = '';
};
</script>

<template>

    <Head title="AstroMatch - Твоя Судьба" />

    <div class="cosmos">
        <div class="stars-overlay"></div>

        <div class="container">
            <header>
                <Star class="icon-spin" :size="32" color="#ffd700" />
                <h1>Astro<span>Match</span></h1>
            </header>

            <!-- ШАГ 1: ФОРМА -->
            <main v-if="!result" class="card fade-in">
                <Sparkles :size="20" color="#ffd700" style="margin-bottom: 15px" />
                <p class="subtitle">Узнай тайну своего рождения</p>

                <div class="input-group">
                    <input v-model="name" type="text" placeholder="Твое имя" />
                    <input v-model="birthDate" type="date" />
                </div>

                <button @click="calculateFirstTime" :disabled="!birthDate || !name" class="btn-main">
                    Раскрыть тайну
                </button>
            </main>

            <!-- ШАГ 2: РЕЗУЛЬТАТ -->
            <section v-else class="result card fade-in">
                <div class="zodiac-badge">{{ result.sign.icon }}</div>
                <h2 class="user-greeting">{{ name }}, ты — <span>{{ result.sign.name }}</span></h2>

                <div class="stats-grid">
                    <div class="stat-box"><small>Стихия</small>
                        <p>{{ result.sign.element }}</p>
                    </div>
                    <div class="stat-box"><small>Число Пути</small>
                        <p>{{ result.lifePath }}</p>
                    </div>
                </div>

                <div class="description-box">
                    <p>✨ {{ result.numText }}</p>
                    <hr class="divider" />
                    <p><b>Идеальная пара:</b> {{ result.sign.match }}</p>
                </div>

                <button class="btn-lock" @click="handleNewCalculationRequest">
                    <Lock :size="16" /> Новый расчет (200 ₽)
                </button>
            </section>
        </div>

        <!-- МОДАЛКА ОПЛАТЫ -->
        <div v-if="showPayment" class="modal-overlay">
            <div class="modal-card">
                <h3>Оплата доступа 💳</h3>
                <p>Переведите <b>200 ₽</b> на ЮMoney</p>
                <div class="wallet-box">4100119466361361</div>
                <p class="comment-label">Комментарий к платежу:</p>
                <div class="order-id">{{ orderId }}</div>

                <a :href="`https://yoomoney.ru`" target="_blank" class="pay-link">
                    Перейти к оплате
                </a>

                <button @click="verifyPayment" :disabled="isChecking" class="verify-btn">
                    {{ isChecking ? 'Проверяем...' : 'Я оплатил' }}
                </button>
                <button @click="showPayment = false" class="close-txt">Закрыть</button>
            </div>
        </div>
        <!-- ЭКРАН КАРТЫ СУДЬБЫ -->
        <div v-if="showDestinyCard" class="modal-overlay destiny-overlay">
            <div class="destiny-card fade-in">
                <div class="card-glow"></div>
                <div class="card-inner">
                    <span class="card-symbol">{{ currentCard.img }}</span>
                    <h3 class="card-title">{{ currentCard.title }}</h3>
                    <p class="card-hint">"{{ currentCard.hint }}"</p>
                    <div class="divider"></div>
                    <p class="card-footer">Ваш амулет на сегодня</p>
                </div>
                <button @click="closeAll" class="btn-main mt-20">Принять дар</button>
            </div>
        </div>

    </div>
</template>

<style>
/* Копируем стили из предыдущих шагов */
:root {
    --gold: #ffd700;
    --bg: #030508;
    --glass: rgba(255, 255, 255, 0.03);
}

body {
    margin: 0;
    background: var(--bg);
    color: white;
    font-family: 'Inter', sans-serif;
}

.cosmos {
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    position: relative;
    background: radial-gradient(circle at center, #111428 0%, #030508 100%);
}

.container {
    width: 100%;
    max-width: 420px;
    padding: 20px;
    z-index: 10;
    text-align: center;
}

header h1 {
    font-weight: 200;
    letter-spacing: 6px;
}

header span {
    color: var(--gold);
    font-weight: 800;
}

.card {
    background: var(--glass);
    backdrop-filter: blur(25px);
    padding: 35px;
    border-radius: 32px;
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.input-group input {
    width: 100%;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
    padding: 15px;
    margin-bottom: 10px;
    border-radius: 12px;
    color: white;
}

.btn-main {
    width: 100%;
    background: var(--gold);
    border: none;
    padding: 15px;
    border-radius: 12px;
    font-weight: 800;
    cursor: pointer;
}

.btn-lock {
    width: 100%;
    background: transparent;
    border: 1px solid var(--gold);
    color: var(--gold);
    padding: 15px;
    border-radius: 12px;
    margin-top: 20px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.85);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 100;
}

.modal-card {
    background: #111428;
    padding: 30px;
    border-radius: 24px;
    text-align: center;
    border: 1px solid var(--gold);
    max-width: 340px;
}

.wallet-box,
.order-id {
    background: rgba(255, 255, 255, 0.1);
    padding: 10px;
    border-radius: 8px;
    margin: 10px 0;
    font-family: monospace;
    color: var(--gold);
}

.pay-link {
    display: block;
    background: white;
    color: black;
    padding: 12px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: bold;
    margin: 15px 0;
}

.verify-btn {
    width: 100%;
    background: var(--gold);
    border: none;
    padding: 12px;
    border-radius: 10px;
    font-weight: bold;
    cursor: pointer;
}

.close-txt {
    background: none;
    border: none;
    color: white;
    opacity: 0.5;
    margin-top: 15px;
    cursor: pointer;
}

.icon-spin {
    animation: spin 15s linear infinite;
}

@keyframes spin {
    from {
        transform: rotate(0deg);
    }

    to {
        transform: rotate(360deg);
    }
}

.fade-in {
    animation: fadeIn 0.5s ease-out;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.destiny-overlay {
    background: radial-gradient(circle, #1a1a2e 0%, #000 100%);
}

.destiny-card {
    position: relative;
    width: 300px;
    padding: 40px 20px;
    background: linear-gradient(135deg, rgba(255, 215, 0, 0.1) 0%, rgba(255, 255, 255, 0.05) 100%);
    border: 1px solid var(--gold);
    border-radius: 40px;
    text-align: center;
    box-shadow: 0 0 50px rgba(255, 215, 0, 0.2);
}

.card-glow {
    position: absolute;
    inset: 0;
    box-shadow: inset 0 0 30px rgba(255, 215, 0, 0.1);
    border-radius: 40px;
    pointer-events: none;
}

.card-symbol {
    font-size: 80px;
    display: block;
    margin-bottom: 20px;
    filter: drop-shadow(0 0 20px var(--gold));
}

.card-title {
    color: var(--gold);
    text-transform: uppercase;
    letter-spacing: 3px;
    font-size: 1.2rem;
}

.card-hint {
    font-style: italic;
    opacity: 0.8;
    line-height: 1.5;
    margin: 20px 0;
}

.mt-20 {
    margin-top: 20px;
}
</style>
