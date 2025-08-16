<?php
$redirect_url = $redirect_url ?? '/dashboard';
?>

<div class="simple-login">
    <h2>ورود</h2>
    
    <form id="simpleLoginForm">
        <div>
            <label>ایمیل:</label>
            <input type="email" name="email" required>
        </div>
        
        <div>
            <label>رمز عبور:</label>
            <input type="password" name="password" required>
        </div>
        
        <button type="submit">ورود</button>
    </form>
    
    <p><a href="#" onclick="showRegister()">حساب ندارید؟ ثبت‌نام</a></p>
    
    <div id="message" style="display:none;"></div>
</div>

<script>
document.getElementById('simpleLoginForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = Object.fromEntries(formData.entries());
    
    callCentralAPI('simple-users', 'login', data)
        .then(response => {
            const messageDiv = document.getElementById('message');
            messageDiv.style.display = 'block';
            
            if (response.success) {
                messageDiv.innerHTML = '<div style="color: green;">' + response.message + '</div>';
                
                // ذخیره token
                localStorage.setItem('user_token', response.token);
                localStorage.setItem('user_data', JSON.stringify(response.user));
                
                // انتقال به صفحه مورد نظر
                setTimeout(() => {
                    window.location.href = '<?php echo $redirect_url; ?>';
                }, 1000);
                
            } else {
                messageDiv.innerHTML = '<div style="color: red;">' + response.message + '</div>';
            }
        })
        .catch(error => {
            document.getElementById('message').innerHTML = '<div style="color: red;">خطا در ارتباط با سرور</div>';
            document.getElementById('message').style.display = 'block';
        });
});

function showRegister() {
    getViewFromCentral('simple-users', 'register').then(html => {
        document.querySelector('.simple-login').outerHTML = html;
    });
}
</script>