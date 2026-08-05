// Show/hide password
function togglePassword(id){
    const input = document.getElementById(id);
    input.type = input.type === "password" ? "text" : "password";
}

// Toast notifications
function showToast(message, type='success', duration=3000){
    const toast = document.createElement('div');
    toast.classList.add('toast');
    if(type==='error') toast.classList.add('error');
    toast.textContent = message;
    document.body.appendChild(toast);
    setTimeout(()=> toast.classList.add('show'), 100);
    setTimeout(()=>{
        toast.classList.remove('show');
        setTimeout(()=> toast.remove(), 500);
    }, duration);
}

