<?php
require_once __DIR__ . '/../config.php';
// Kullanıcı ekle
$roles = $pdo->query('SELECT * FROM roles')->fetchAll();
$units = $pdo->query('SELECT * FROM units')->fetchAll();
$error = '';
$success = '';
if (isset($_POST['add_user'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role_id = $_POST['role_id'] ?? '';
    $unit_id = $_POST['unit_id'] ?? '';
    if ($username && $password && $full_name && $role_id && $unit_id) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare('INSERT INTO users (username, password, full_name, email, role_id, unit_id) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$username, $hash, $full_name, $email, $role_id, $unit_id]);
            $success = 'Kullanıcı başarıyla eklendi!';
        } catch (PDOException $e) {
            $error = 'Kullanıcı adı zaten kayıtlı!';
        }
    } else {
        $error = 'Tüm zorunlu alanları doldurun!';
    }
}
// Kullanıcı sil
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$del_id]);
    $success = 'Kullanıcı silindi!';
}
// Kullanıcılar listesi
$users = $pdo->query('SELECT u.*, r.name as role, un.name as unit FROM users u JOIN roles r ON u.role_id=r.id JOIN units un ON u.unit_id=un.id')->fetchAll();
?>
<div class='row'>
    <div class='col-md-6'>
        <h5>Kullanıcı Ekle</h5>
        <?php if($error): ?><div class='alert alert-danger'><?php echo $error; ?></div><?php endif; ?>
        <?php if($success): ?><div class='alert alert-success'><?php echo $success; ?></div><?php endif; ?>
        <form method='post'>
            <div class='mb-2'><input type='text' name='username' class='form-control' placeholder='Kullanıcı Adı' required></div>
            <div class='mb-2'><input type='password' name='password' class='form-control' placeholder='Parola' required></div>
            <div class='mb-2'><input type='text' name='full_name' class='form-control' placeholder='Ad Soyad' required></div>
            <div class='mb-2'><input type='email' name='email' class='form-control' placeholder='E-posta'></div>
            <div class='mb-2'><select name='role_id' class='form-control' required><option value=''>Rol</option><?php foreach($roles as $r){echo "<option value='{$r['id']}'>{$r['name']}</option>";}?></select></div>
            <div class='mb-2'><select name='unit_id' class='form-control' required><option value=''>Birim</option><?php foreach($units as $u){echo "<option value='{$u['id']}'>{$u['name']}</option>";}?></select></div>
            <button type='submit' name='add_user' class='btn btn-success'>Ekle</button>
        </form>
    </div>
    <div class='col-md-6'>
        <h5>Kullanıcılar</h5>
        <table class='table table-bordered table-sm'>
            <thead><tr><th>#</th><th>Kullanıcı Adı</th><th>Ad Soyad</th><th>Rol</th><th>Birim</th><th>Sil</th></tr></thead>
            <tbody>
            <?php foreach($users as $i=>$u): ?>
                <tr>
                    <td><?php echo $i+1; ?></td>
                    <td><?php echo htmlspecialchars($u['username']); ?></td>
                    <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($u['role']); ?></td>
                    <td><?php echo htmlspecialchars($u['unit']); ?></td>
                    <td><a href='?tab=users&delete=<?php echo $u['id']; ?>' class='btn btn-danger btn-sm' onclick='return confirm("Silinsin mi?")'>Sil</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
