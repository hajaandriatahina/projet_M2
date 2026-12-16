<?php
/**
 * app/Views/login.php
 * Page de connexion plein écran — CodeIgniter 4 (CSS intégré)
 * Gauche : logo, slogan, photo de l'usine et valeurs
 * Droite : formulaire
 * Aucun CDN, aucune carte flottante
 */
$validation = $validation ?? \Config\Services::validation();
$logo  = base_url('assets/images/logo-socolait.png');
$photo = base_url('assets/images/login-usine.png');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion | KPI Socolait</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        html,body{height:100%}
        body{display:flex;overflow:hidden;background:#fff;color:#1e293b;font-family:"Segoe UI",system-ui,Arial,sans-serif}
        img,svg{display:block}
        .visuel{width:55%;height:100%;display:flex;flex-direction:column;overflow:hidden;background:linear-gradient(180deg,#cfe8ff 0%,#f4faff 30%,#5fb2f2 62%,#1693e9 100%)}
        .entete{flex-shrink:0;text-align:center;padding:4vh 32px 0;position:relative;z-index:1}
        .entete img{height:18vh;margin:0 auto}
        .slogan{margin-top:2vh;font-size:clamp(20px,3.4vh,32px);font-weight:600;font-style:italic;line-height:1.35;color:#1e3a8a}
        .photo{flex:1;min-height:0;position:relative}
        .photo img{position:absolute;left:0;bottom:0;width:100%;height:85%;object-fit:cover;object-position:65% bottom;-webkit-mask-image:linear-gradient(to bottom,transparent,#000 30%);mask-image:linear-gradient(to bottom,transparent,#000 30%)}
        .valeurs{flex-shrink:0;position:relative;background:#1e3a8a;color:#fff}
        .vague{position:absolute;left:0;bottom:100%;width:100%;height:40px;margin-bottom:-1px}
        .valeurs ul{display:grid;grid-template-columns:repeat(4,1fr);list-style:none;padding:20px 0;text-align:center;font-size:14px;font-weight:600}
        .valeurs li+li{border-left:1px solid rgba(255,255,255,.4)}
        .valeurs li svg{width:28px;height:28px;margin:0 auto 6px}
        .formulaire{width:45%;height:100%;overflow-y:auto;display:flex;padding:24px clamp(24px,5vw,80px)}
        .boite{width:100%;max-width:448px;margin:auto;text-align:center}
        .logo{height:clamp(64px,12vh,96px);margin:0 auto}
        h1{margin-top:2vh;font-size:36px;font-weight:800;color:#1e3a8a}
        .sous-titre{margin-top:6px;color:#475569}
        .separateur{display:flex;align-items:center;gap:16px;margin:2.5vh 0;color:#1d4ed8}
        .separateur span{flex:1;height:1px;background:#1d4ed8}
        .separateur svg{width:16px;height:20px}
        .alerte{margin-bottom:16px;padding:12px 16px;border:1px solid;border-radius:12px;font-size:14px;text-align:left;display:flex;gap:12px}
        .alerte svg{width:20px;height:20px;flex-shrink:0}
        .erreur{color:#b91c1c;background:#fef2f2;border-color:#fecaca}
        .succes{color:#15803d;background:#f0fdf4;border-color:#bbf7d0}
        form{text-align:left}
        .champ{margin-bottom:18px}
        .sr-only{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)}
        .saisie{position:relative}
        .saisie input{width:100%;height:56px;padding:0 56px;border:1px solid #bfdbfe;border-radius:12px;font:inherit;outline:none}
        .saisie input:focus{border-color:#1d4ed8;box-shadow:0 0 0 4px rgba(59,130,246,.15)}
        .saisie input.invalide{border-color:#f87171}
        .icone{position:absolute;left:16px;top:16px;width:24px;height:24px;color:#1e3a8a;pointer-events:none}
        .oeil{position:absolute;right:0;top:0;height:56px;padding:0 16px;border:0;background:none;color:#1e3a8a;cursor:pointer}
        .oeil svg{width:24px;height:24px}
        .hidden{display:none!important}
        .message-champ{margin-top:6px;font-size:12px;color:#dc2626}
        .options{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px;font-size:14px;color:#475569}
        .options label{display:flex;align-items:center;gap:10px;cursor:pointer}
        .options input{width:16px;height:16px}
        .options a{color:#1d4ed8;font-weight:600;text-decoration:none}
        .bouton{width:100%;height:56px;display:flex;align-items:center;justify-content:center;gap:12px;border:0;border-radius:12px;background:#1e3a8a;color:#fff;font:600 18px inherit;font-family:inherit;font-size:18px;font-weight:600;cursor:pointer;box-shadow:0 10px 15px -3px rgba(0,0,0,.15)}
        .bouton:hover{background:#1e40af}
        .bouton svg{width:24px;height:24px}
        .aide{margin-top:3vh;font-size:14px;color:#64748b}
        a:focus-visible,button:focus-visible{outline:3px solid #60a5fa;outline-offset:2px}
        @media(max-width:767px){.visuel{display:none}.formulaire{width:100%}}
    </style>
</head>

<body>

    <!-- ==================== GAUCHE : VISUEL SOCOLAIT ==================== -->
    <section class="visuel">

        <!-- Logo + slogan -->
        <div class="entete">
            <img src="<?= $logo ?>" alt="Socolait" >
            <p class="slogan">
                Ensemble pour une nutrition<br>de qualité
            </p>
        </div>

        <!-- Photo de l'usine -->
        <div class="photo">
            <img src="<?= $photo ?>" alt="Verre de lait devant l'usine Socolait">
        </div>

        <!-- Vague + valeurs -->
        <div class="valeurs">
            <svg class="vague" viewBox="0 0 800 40" preserveAspectRatio="none" aria-hidden="true">
                <path d="M0 4C200 0 350 38 560 34C660 32 740 20 800 14V40H0Z" fill="#dc2626"/>
                <path d="M0 14C200 10 350 46 560 41C660 39 740 28 800 22V40H0Z" fill="#1e3a8a"/>
            </svg>

            <ul>
                <li>
                    <svg fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M5 21v-6M12 21v-9M19 21v-12M4 11l6-6 3 3 6-6M15 2h4v4"/>
                    </svg>
                    Performance
                </li>
                <li>
                    <svg fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="9" r="6"/><path d="M9.5 9l2 2 3-3.5M8.5 14.5L7 22l5-3 5 3-1.5-7.5"/>
                    </svg>
                    Qualité
                </li>
                <li>
                    <svg fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M2 7l4-2 4 2 3-1 5-1 4 2v8l-3 1-5 4-8-5-4-1zM13 6l-4 5c1.5 1.5 3 1 5-1l5 5"/>
                    </svg>
                    Engagement
                </li>
                <li>
                    <svg fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M20 4C9 3 4 9 5 15c1 5 8 6 12 2 3-3 3-8 3-13zM4 21c3-6 7-9 11-11"/>
                    </svg>
                    Durabilité
                </li>
            </ul>
        </div>
    </section>

    <!-- ==================== DROITE : FORMULAIRE ==================== -->
    <section class="formulaire">

        <div class="boite">

            <!-- Logo + titre -->
            <div>
                <img src="<?= $logo ?>" alt="Socolait" class="logo">
                <h1>Connexion</h1>
                <p class="sous-titre">Digitalisation et Automatisation KPI</p>
            </div>

            <!-- Séparateur goutte -->
            <div class="separateur" aria-hidden="true">
                <span></span>
                <svg fill="currentColor" viewBox="0 0 16 20"><path d="M8 0C5 5 1 9 1 13a7 7 0 0014 0C15 9 11 5 8 0z"/></svg>
                <span></span>
            </div>

            <!-- Messages flash -->
            <?php if (session()->getFlashdata('error')): ?>
                <div class="alerte erreur">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10A8 8 0 11 2 10a8 8 0 0116 0zm-8-4a1 1 0 00-1 1v3a1 1 0 002 0V7a1 1 0 00-1-1zm0 8a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>
                    </svg>
                    <span><?= esc(session()->getFlashdata('error')) ?></span>
                </div>
            <?php endif; ?>

            <?php if (session()->getFlashdata('success')): ?>
                <div class="alerte succes">
                    <?= esc(session()->getFlashdata('success')) ?>
                </div>
            <?php endif; ?>

            <form action="<?= site_url('login') ?>" method="post" novalidate>
                <?= csrf_field() ?>

                <!-- Email -->
                <div class="champ">
                    <label for="email" class="sr-only">Adresse e-mail</label>
                    <div class="saisie">
                        <svg class="icone" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M4 5h16a2 2 0 011.9 1.4L12 12.8 2.1 6.4A2 2 0 014 5zM2 8.8l10 6.400 10-6.400V17a2 2 0 01-2 2H4a2 2 0 01-2-2z"/>
                            </svg>
                        <input type="email" id="email" name="email" value="<?= esc(old('email')) ?>"
                               placeholder="Adresse e-mail" autocomplete="email" required autofocus
                               class="<?= $validation->hasError('email') ? 'invalide' : '' ?>">
                    </div>
                    <?php if ($validation->hasError('email')): ?>
                        <p class="message-champ"><?= esc($validation->getError('email')) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Mot de passe -->
                <div class="champ">
                    <label for="password" class="sr-only">Mot de passe</label>
                    <div class="saisie">
                        <svg class="icone" fill="currentColor" viewBox="0 0 24 24">
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M7 9V7a5 5 0 0110 0v2h1a2 2 0 012 2v9a2 2 0 01-2 2H6a2 2 0 01-2-2v-9a2 2 0 012-2zm2 0h6V7a3 3 0 00-6 0zm3 4a1.800 1.800 0 00-1 3.300V19h2v-2.700a1.800 1.800 0 00-1-3.300z"/>
                            </svg>
                        <input type="password" id="password" name="password" placeholder="Mot de passe"
                               autocomplete="current-password" required
                               class="<?= $validation->hasError('password') ? 'invalide' : '' ?>">
                        <button type="button" id="togglePwd" aria-label="Afficher le mot de passe" aria-pressed="false"
                                class="oeil">
                            <svg id="eyeOn" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <svg id="eyeOff" class="hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/>
                            </svg>
                        </button>
                    </div>
                    <?php if ($validation->hasError('password')): ?>
                        <p class="message-champ"><?= esc($validation->getError('password')) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Se souvenir + mot de passe oublié -->
                <div class="options">
                    <label>
                        <input type="checkbox" name="remember" value="1">
                        <span>Se souvenir de moi</span>
                    </label>
                    <a href="#">Mot de passe oublié ?</a>
                </div>

                <!-- Bouton -->
                <button type="submit"
                        class="bouton">
                    <svg fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M3 12h12M11 8l4 4-4 4M14 4h5a2 2 0 012 2v12a2 2 0 01-2 2h-5"/>
                    </svg>
                    Se connecter
                </button>
            </form>

            <p class="aide">
                Pas de compte ? <span>Contactez l'administrateur.</span>
            </p>
        </div>
    </section>

    <script>
        const pwd = document.getElementById('password');
        const togglePwd = document.getElementById('togglePwd');
        const eyeOn = document.getElementById('eyeOn');
        const eyeOff = document.getElementById('eyeOff');

        togglePwd.addEventListener('click', () => {
            const show = pwd.type === 'password';
            pwd.type = show ? 'text' : 'password';
            eyeOn.classList.toggle('hidden', show);
            eyeOff.classList.toggle('hidden', !show);
            togglePwd.setAttribute('aria-pressed', show ? 'true' : 'false');
            togglePwd.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
        });
    </script>
</body>
</html>