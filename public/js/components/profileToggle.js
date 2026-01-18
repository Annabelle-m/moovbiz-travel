document.addEventListener('DOMContentLoaded', () => {

    const title = document.getElementById('profile-title');
    const readBlock = document.getElementById('profile-read');
    const editBtn = document.getElementById('edit-profile-btn');
    const cancelBtn = document.getElementById('cancel-edit-btn');
    const editInfo = document.getElementById('edit-info');
    const form = document.getElementById('profile-edit');

    if (!title || !editBtn || !cancelBtn || !form) return;

    editBtn.addEventListener('click', () => {
        title.style.display = 'none';
        readBlock.style.display = 'none';
        editBtn.style.display = 'none';
        editInfo.style.display = 'block';
        form.style.display = 'block';
    });

    cancelBtn.addEventListener('click', () => {
        form.style.display = 'none';
        title.style.display = 'block';
        readBlock.style.display = 'block';
        editBtn.style.display = 'inline-block';
        editInfo.style.display = 'none'; 
    });
});
