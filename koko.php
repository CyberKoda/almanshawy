<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>رسالة ترحيبية</title>
    <style>
        /* خلفية التعتيم */
        .welcome-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(19, 37, 58, 0.75);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            opacity: 0;
            visibility: hidden;
            transition: all 0.4s ease;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        /* إظهار النافذة */
        .welcome-overlay.show {
            opacity: 1;
            visibility: visible;
        }

        /* صندوق الرسالة */
        .welcome-box {
            background: #ffffff;
            padding: 35px 45px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.25);
            border-top: 5px solid #c59d5f;
            max-width: 400px;
            width: 90%;
            transform: scale(0.7);
            transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .welcome-overlay.show .welcome-box {
            transform: scale(1);
        }

        /* الجملة الأولى */
        .main-text {
            font-size: 26px;
            font-weight: bold;
            color: #162238;
            margin: 0 0 12px 0;
        }

        /* الكلمة المنفردة في الأسفل بلون مختلف */
        .sub-word {
            display: block;
            font-size: 30px;
            font-weight: 800;
            color: #e11d48;
            /* لون وردي/أحمر مميز */
            margin-bottom: 25px;
            animation: wiggle 1.5s infinite ease-in-out;
        }

        /* زر الإغلاق */
        .close-btn {
            background-color: #162238;
            color: #ffffff;
            border: none;
            padding: 10px 30px;
            font-size: 16px;
            font-weight: bold;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        .close-btn:hover {
            background-color: #c59d5f;
        }

        /* حركة اهتزاز خفيفة لكلمة يختشي */
        @keyframes wiggle {

            0%,
            100% {
                transform: rotate(0deg);
            }

            25% {
                transform: rotate(-4deg);
            }

            75% {
                transform: rotate(4deg);
            }
        }
    </style>
</head>

<body>

    <!-- هيكل الرسالة الترحيبية -->
    <div id="welcomeModal" class="welcome-overlay">
        <div class="welcome-box">
            <p class="main-text">يا خلبوصه انتي</p>
            <span class="sub-word">يختشي</span>
            <button id="closeWelcome" class="close-btn">إغلاق</button>
        </div>
    </div>

    <script>
        // إظهار الرسالة فور تحميل الصفحة
        window.addEventListener('DOMContentLoaded', () => {
            const modal = document.getElementById('welcomeModal');
            const closeBtn = document.getElementById('closeWelcome');

            // تأخير بسيط (300 مللي ثانية) لإعطاء تأثير ظهور ناعم
            setTimeout(() => {
                modal.classList.add('show');
            }, 300);

            // إغلاق الرسالة عند الضغط على الزر
            closeBtn.addEventListener('click', () => {
                modal.classList.remove('show');
            });

            // إغلاق الرسالة عند الضغط في أي مكان خارج الصندوق
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    modal.classList.remove('show');
                }
            });
        });
    </script>

</body>

</html>