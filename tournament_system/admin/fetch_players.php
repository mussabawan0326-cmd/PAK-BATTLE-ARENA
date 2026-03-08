<?php
require_once "../config/config.php";

if(isset($_POST['t_id'])){
    $t_id = intval($_POST['t_id']);
    
    // صرف وہی کھلاڑی لائیں جو اس ٹورنامنٹ میں شامل ہیں
    $query = "SELECT u.id, u.username FROM participants p 
              JOIN users u ON p.user_id = u.id 
              WHERE p.tournament_id = $t_id";
    $result = $conn->query($query);
    
    echo '<option value="">کھلاڑی منتخب کریں...</option>';
    if($result->num_rows > 0){
        while($row = $result->fetch_assoc()){
            echo '<option value="'.$row['id'].'">'.$row['username'].' (ID: '.$row['id'].')</option>';
        }
    } else {
        echo '<option value="">کوئی کھلاڑی نہیں ملا</option>';
    }
}
?>