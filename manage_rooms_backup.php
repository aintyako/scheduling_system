<?php
// manage_rooms.php
include 'config/db.php';
include 'includes/header.php';
include 'includes/sidebar.php';

// POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['action']) && $_POST['action'] === 'add_room') {
        $name = trim($_POST['room_name']);
        $stmt = $conn->prepare("INSERT INTO rooms (room_name) VALUES (?)");
        $stmt->bind_param("s",$name);
        $stmt->execute(); $stmt->close();
        header("Location: manage_rooms.php"); exit;
    }
    if (!empty($_POST['action']) && $_POST['action'] === 'edit_room') {
        $id = intval($_POST['id']); $name = trim($_POST['room_name']);
        $stmt = $conn->prepare("UPDATE rooms SET room_name=? WHERE id=?");
        $stmt->bind_param("si",$name,$id); $stmt->execute(); $stmt->close();
        header("Location: manage_rooms.php"); exit;
    }
    if (!empty($_POST['action']) && $_POST['action'] === 'delete_room') {
        $id = intval($_POST['id']);
        $stmt = $conn->prepare("DELETE FROM rooms WHERE id=?");
        $stmt->bind_param("i",$id); $stmt->execute(); $stmt->close();
        header("Location: manage_rooms.php"); exit;
    }
}
?>

<style>.main-content{margin-top:90px !important;} .card-custom{border-radius:12px;}</style>

<div class="main-content p-4">
    <div class="page-header-box d-flex align-items-center gap-3 mb-3">
        <div class="page-header-icon"><i class="fas fa-door-open"></i></div>
        <div>
            <h4 class="fw-bold mb-0">Manage Rooms</h4>
            <small>Add and manage room master list</small>
        </div>
    </div>

    <div class="card card-custom p-3">
        <div class="d-flex justify-content-between mb-3">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addRoomModal"><i class="fas fa-plus"></i> Add Room</button>
            <input id="roomSearch" class="form-control" placeholder="Search room..." style="max-width:360px;">
        </div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light"><tr><th>#</th><th>Room Name</th><th>Action</th></tr></thead>
                <tbody>
                <?php $q = $conn->query("SELECT * FROM rooms ORDER BY room_name");
                $i=1; while($r=$q->fetch_assoc()): ?>
                <tr>
                    <td><?=$i++;?></td>
                    <td><?=htmlspecialchars($r['room_name']);?></td>
                    <td>
                        <button class="btn btn-sm btn-info" onclick='openEditRoom(<?=json_encode($r)?>)'><i class="fas fa-edit"></i> Edit</button>
                        <form method="POST" style="display:inline-block" onsubmit="return confirm('Delete this room?')">
                            <input type="hidden" name="action" value="delete_room">
                            <input type="hidden" name="id" value="<?=$r['id'];?>">
                            <button class="btn btn-sm btn-danger" type="submit"><i class="fas fa-trash"></i> Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add/Edit modals -->
<div class="modal fade" id="addRoomModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content" method="POST">
  <div class="modal-header"><h5 class="modal-title">Add Room</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><input type="hidden" name="action" value="add_room"><label class="form-label">Room Name</label><input name="room_name" class="form-control" required></div>
  <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-success" type="submit">Save</button></div>
</form></div></div>

<div class="modal fade" id="editRoomModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content" method="POST">
  <div class="modal-header"><h5 class="modal-title">Edit Room</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><input type="hidden" name="action" value="edit_room"><input type="hidden" name="id" id="edit_room_id"><label class="form-label">Room Name</label><input name="room_name" id="edit_room_name" class="form-control" required></div>
  <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Save</button></div>
</form></div></div>

<script>
document.getElementById('roomSearch').addEventListener('input', function(){
 const q=this.value.toLowerCase();
 document.querySelectorAll('table tbody tr').forEach(tr=>{
  tr.style.display = tr.innerText.toLowerCase().includes(q) ? '' : 'none';
 })
});
function openEditRoom(data){
 document.getElementById('edit_room_id').value = data.id;
 document.getElementById('edit_room_name').value = data.room_name;
 new bootstrap.Modal(document.getElementById('editRoomModal')).show();
}
</script>

<?php include 'includes/footer.php'; ?>
