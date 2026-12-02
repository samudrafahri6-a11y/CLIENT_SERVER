<?php
session_start();
require_once __DIR__ . '/koneksi.php';

if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../Tugas.html');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Resep - Panel Admin</title>
    <link rel="stylesheet" href="../dasboard.html/admin_dashboard.css?v=20261124-2">
    <style>
        .recipe-admin-grid { display:grid; grid-template-columns:minmax(320px,.8fr) 1.2fr; gap:1.25rem; }
        .recipe-form label { display:block; margin:.8rem 0 .35rem; font-weight:700; }
        .recipe-form input, .recipe-form select, .recipe-form textarea { width:100%; box-sizing:border-box; min-height:42px; padding:.65rem; border:1px solid #d8c6b0; border-radius:8px; font:inherit; }
        .recipe-form textarea { min-height:90px; }
        .dynamic-row { display:grid; grid-template-columns:1fr 1fr auto; gap:.5rem; margin:.4rem 0; }
        .dynamic-row.alat-row { grid-template-columns:1fr auto; }
        .dynamic-row button, .secondary-button { border:0; border-radius:8px; padding:.55rem .75rem; cursor:pointer; }
        .admin-status { min-height:24px; color:#a34f32; }
        .recipe-admin-table { width:100%; border-collapse:collapse; }
        .recipe-admin-table th,.recipe-admin-table td { border-bottom:1px solid #eee3d7; padding:.75rem; text-align:left; }
        .recipe-admin-table button { margin:.15rem; border:0; border-radius:7px; padding:.45rem .65rem; cursor:pointer; }
        @media(max-width:900px){ .recipe-admin-grid{grid-template-columns:1fr;} }
    </style>
</head>
<body>
<header class="topbar">
    <div><p class="eyebrow">Rasa Nusantara</p><h1>Kelola Resep</h1></div>
    <div class="admin-actions">
        <a class="logout-button" href="admin_dashboard.php">Dashboard</a>
        <form action="api/admin_logout.php" method="post"><button class="logout-button" type="submit">Keluar</button></form>
    </div>
</header>
<main class="dashboard recipe-admin-grid">
    <section class="panel">
        <h2 id="formTitle">Tambah resep</h2>
        <p id="adminStatus" class="admin-status" role="status"></p>
        <form id="recipeForm" class="recipe-form">
            <input id="recipeId" type="hidden">
            <label for="recipeProvince">Provinsi</label>
            <select id="recipeProvince" required><option value="">Pilih provinsi</option></select>
            <label for="recipeName">Nama makanan</label>
            <input id="recipeName" type="text" maxlength="150" required>
            <label for="recipeDescription">Deskripsi</label>
            <textarea id="recipeDescription" required></textarea>
            <label for="recipeImage">Foto</label>
            <input id="recipeImage" type="file" accept="image/jpeg,image/png,image/webp">

            <label>Bahan</label>
            <div id="ingredientRows"></div>
            <button type="button" class="secondary-button" data-add="bahan">Tambah bahan</button>

            <label>Alat</label>
            <div id="toolRows"></div>
            <button type="button" class="secondary-button" data-add="alat">Tambah alat</button>

            <label>Langkah</label>
            <div id="stepRows"></div>
            <button type="button" class="secondary-button" data-add="langkah">Tambah langkah</button>

            <button class="small-order" type="submit" style="margin-top:1rem">Simpan resep</button>
            <button id="resetForm" class="secondary-button" type="button">Batal</button>
        </form>
    </section>
    <section class="panel">
        <h2>Daftar resep</h2>
        <table class="recipe-admin-table">
            <thead><tr><th>Nama</th><th>Provinsi</th><th>Aksi</th></tr></thead>
            <tbody id="recipeAdminRows"><tr><td colspan="3">Memuat...</td></tr></tbody>
        </table>
    </section>
</main>
<script>
const provinceSelect = document.getElementById('recipeProvince');
const form = document.getElementById('recipeForm');
const statusEl = document.getElementById('adminStatus');
const rows = document.getElementById('recipeAdminRows');
const ingredientRows = document.getElementById('ingredientRows');
const toolRows = document.getElementById('toolRows');
const stepRows = document.getElementById('stepRows');

function addIngredient(name='', amount='') {
    const row = document.createElement('div');
    row.className = 'dynamic-row';
    row.innerHTML = `<input type="text" placeholder="Nama bahan" value="${name.replaceAll('"','&quot;')}"><input type="text" placeholder="Takaran" value="${amount.replaceAll('"','&quot;')}"><button type="button">Hapus</button>`;
    row.querySelector('button').addEventListener('click', () => row.remove());
    ingredientRows.appendChild(row);
}
function addTool(name='') {
    const row = document.createElement('div');
    row.className = 'dynamic-row alat-row';
    row.innerHTML = `<input type="text" placeholder="Nama alat" value="${name.replaceAll('"','&quot;')}"><button type="button">Hapus</button>`;
    row.querySelector('button').addEventListener('click', () => row.remove());
    toolRows.appendChild(row);
}
function addStep(text='') {
    const row = document.createElement('div');
    row.className = 'dynamic-row alat-row';
    row.innerHTML = `<textarea placeholder="Deskripsi langkah">${text}</textarea><button type="button">Hapus</button>`;
    row.querySelector('button').addEventListener('click', () => row.remove());
    stepRows.appendChild(row);
}

function resetForm() {
    form.reset();
    document.getElementById('recipeId').value = '';
    document.getElementById('formTitle').textContent = 'Tambah resep';
    ingredientRows.innerHTML = '';
    toolRows.innerHTML = '';
    stepRows.innerHTML = '';
    addIngredient();
    addTool();
    addStep();
}

async function loadProvinces() {
    const response = await fetch('api/resep.php?action=provinces');
    const result = await response.json();
    result.data.forEach((province) => provinceSelect.add(new Option(province.nama_provinsi, province.id)));
}

async function loadRecipes() {
    const response = await fetch('api/resep.php?action=list');
    const result = await response.json();
    if (!result.data.length) {
        rows.innerHTML = '<tr><td colspan="3">Belum ada resep.</td></tr>';
        return;
    }
    rows.innerHTML = '';
    result.data.forEach((recipe) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `<td>${recipe.nama_makanan}</td><td>${recipe.nama_provinsi}</td><td><button type="button" data-edit="${recipe.id}">Edit</button><button type="button" data-delete="${recipe.id}">Hapus</button></td>`;
        rows.appendChild(tr);
    });
    rows.querySelectorAll('[data-edit]').forEach((button) => button.addEventListener('click', () => editRecipe(button.dataset.edit)));
    rows.querySelectorAll('[data-delete]').forEach((button) => button.addEventListener('click', () => deleteRecipe(button.dataset.delete)));
}

async function editRecipe(id) {
    const response = await fetch(`api/resep.php?action=detail&id=${encodeURIComponent(id)}`);
    const result = await response.json();
    if (!response.ok) return;
    const recipe = result.data;
    document.getElementById('recipeId').value = recipe.id;
    document.getElementById('formTitle').textContent = 'Edit resep';
    provinceSelect.value = recipe.provinsi_id;
    document.getElementById('recipeName').value = recipe.nama_makanan;
    document.getElementById('recipeDescription').value = recipe.deskripsi;
    ingredientRows.innerHTML = '';
    toolRows.innerHTML = '';
    stepRows.innerHTML = '';
    recipe.bahan.forEach((item) => addIngredient(item.nama_bahan, item.takaran));
    recipe.alat.forEach((item) => addTool(item.nama_alat));
    recipe.langkah.forEach((item) => addStep(item.deskripsi));
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

async function deleteRecipe(id) {
    if (!confirm('Hapus resep ini beserta bahan, alat, dan langkahnya?')) return;
    const formData = new FormData();
    formData.set('action', 'delete');
    formData.set('id', id);
    const response = await fetch('api/admin_resep.php', { method:'POST', body:formData });
    const result = await response.json();
    statusEl.textContent = result.message;
    if (response.ok) loadRecipes();
}

document.querySelectorAll('[data-add]').forEach((button) => button.addEventListener('click', () => {
    if (button.dataset.add === 'bahan') addIngredient();
    if (button.dataset.add === 'alat') addTool();
    if (button.dataset.add === 'langkah') addStep();
}));
document.getElementById('resetForm').addEventListener('click', resetForm);

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const id = document.getElementById('recipeId').value;
    const bahan = [...ingredientRows.querySelectorAll('.dynamic-row')].map((row) => {
        const inputs = row.querySelectorAll('input');
        return { nama: inputs[0].value.trim(), takaran: inputs[1].value.trim() };
    }).filter((item) => item.nama);
    const alat = [...toolRows.querySelectorAll('.dynamic-row')].map((row) => ({ nama: row.querySelector('input').value.trim() })).filter((item) => item.nama);
    const langkah = [...stepRows.querySelectorAll('.dynamic-row')].map((row) => ({ deskripsi: row.querySelector('textarea').value.trim() })).filter((item) => item.deskripsi);

    const formData = new FormData();
    formData.set('action', id ? 'update' : 'create');
    if (id) formData.set('id', id);
    formData.set('id_provinsi', provinceSelect.value);
    formData.set('nama_makanan', document.getElementById('recipeName').value);
    formData.set('deskripsi', document.getElementById('recipeDescription').value);
    formData.set('bahan', JSON.stringify(bahan));
    formData.set('alat', JSON.stringify(alat));
    formData.set('langkah', JSON.stringify(langkah));
    const image = document.getElementById('recipeImage').files[0];
    if (image) formData.set('gambar', image);

    const response = await fetch('api/admin_resep.php', { method:'POST', body:formData });
    const result = await response.json();
    statusEl.textContent = result.message;
    if (response.ok) {
        resetForm();
        loadRecipes();
    }
});

(async () => {
    await loadProvinces();
    await loadRecipes();
    resetForm();
})();
</script>
</body>
</html>
