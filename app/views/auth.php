<?php $isRegister = $page === 'register'; ?>
<section class="auth-wrap">
    <div class="auth-aside">
        <p class="eyebrow">A GENTLER WAY TO GET SUPPORT</p>
        <h1><?= $isRegister ? 'Your wellbeing journey starts here.' : 'Welcome back to your space.' ?></h1>
        <p><?= $isRegister ? 'Create a private account to find a counsellor and book the support you deserve.' : 'Sign in to manage your sessions and stay connected with your support.' ?></p>
        <div class="auth-aside-mark">♡</div>
    </div>
    <div class="auth-card">
        <p class="eyebrow"><?= $isRegister ? 'GET STARTED' : 'GOOD TO SEE YOU' ?></p>
        <h2><?= $isRegister ? 'Create your account' : 'Sign in' ?></h2>
        <p class="muted"><?= $isRegister ? 'Your details stay private and secure.' : 'Enter your details to continue.' ?></p>
        <form method="post" action="index.php" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="<?= $isRegister ? 'register' : 'login' ?>">
            <?php if ($isRegister): ?>
                <label>Full name<input name="full_name" autocomplete="name" maxlength="120" required></label>
                <label>Username<input name="username" autocomplete="username" minlength="3" maxlength="60" required></label>
            <?php endif; ?>
            <label>Email address<input type="email" name="email" autocomplete="email" maxlength="190" required></label>
            <?php if ($isRegister): ?><label>Phone number <span class="optional">(optional)</span><input name="phone" type="tel" autocomplete="tel" maxlength="30"></label><?php endif; ?>
            <label>Password<input type="password" name="password" autocomplete="<?= $isRegister ? 'new-password' : 'current-password' ?>" <?= $isRegister ? 'minlength="10"' : '' ?> required></label>
            <button class="button button-full" type="submit"><?= $isRegister ? 'Create account' : 'Sign in' ?> <span aria-hidden="true">→</span></button>
        </form>
        <p class="auth-switch"><?= $isRegister ? 'Already have an account?' : 'New to MindWell?' ?> <a href="index.php?page=<?= $isRegister ? 'login' : 'register' ?>"><?= $isRegister ? 'Sign in' : 'Create an account' ?></a></p>
    </div>
</section>
