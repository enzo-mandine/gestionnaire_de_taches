document.querySelectorAll('.toast').forEach((toast) => {
    bootstrap.Toast.getOrCreateInstance(toast).show();
});
