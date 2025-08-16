<?php
$redirect_url = $redirect_url ?? '/dashboard';
?>

<div class="simple-register">
    <h2>ثبت‌نام</h2>
    
    <form id="simpleRegisterForm">
        <div>
            <label>نام:</label>
            <input type="text" name="name" required>
        </div>
        
        <div>
            <label>ایمیل:</label>
            <input type="email" name="email" required>
        </div>
        
        <div>
            <label>رمز عبور:</label>
            <input type="password" name="password" required>
        </div>
        
        <button type="submit">ثبت‌نام</button>
    </form>
    
    <p><a href="#" onclick="showLogin()">قبلاً عضو شده‌اید؟ ورود</a></p>
    
    <div id="message" style="display:none;"></div>
</div>

<script>
document.getElementById('simpleRegisterForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = Object.fromEntries(formData.entries());
    
    callCentralAPI('simple-users', 'register', data)
        .then(response => {
            const messageDiv = document.getElementById('message');
            messageDiv.style.display = 'block';
            
            if (response.success) {
                messageDiv.innerHTML = '<div style="color: green;">' + response.message + '</div>';
                this.reset();
            } else {
                messageDiv.innerHTML = '<div style="color: red;">' + response.message + '</div>';
            }
        })
        .catch(error => {
            document.getElementById('message').innerHTML = '<div style="color: red;">خطا در ارتباط با سرور</div>';
            document.getElementById('message').style.display = 'block';
        });
});

function showLogin() {
    getViewFromCentral('simple-users', 'login').then(html => {
        document.querySelector('.simple-register').outerHTML = html;
    });
}
</script>