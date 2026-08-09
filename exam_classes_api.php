<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data   = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $_GET['action'] ?? $data['action'] ?? 'list';

switch ($action) {
    case 'list':
        $rows = $conn->query("SELECT c.*, COUNT(m.id) as member_count
            FROM exam_classes c LEFT JOIN exam_class_members m ON c.id=m.class_id
            GROUP BY c.id ORDER BY c.id DESC")->fetch_all(MYSQLI_ASSOC);
        echo json_encode($rows);
        break;

    case 'get':
        $id = intval($_GET['id'] ?? 0);
        $cls = $conn->prepare("SELECT * FROM exam_classes WHERE id=?");
        $cls->bind_param("i",$id); $cls->execute();
        $class = $cls->get_result()->fetch_assoc(); $cls->close();
        // اعضا
        $mem = $conn->prepare("SELECT m.*, u.full_name, u.phone FROM exam_class_members m JOIN users u ON m.user_id=u.id WHERE m.class_id=?");
        $mem->bind_param("i",$id); $mem->execute();
        $members = $mem->get_result()->fetch_all(MYSQLI_ASSOC); $mem->close();
        echo json_encode(['class'=>$class,'members'=>$members]);
        break;

    case 'save':
        $id   = intval($data['id'] ?? 0);
        $name = trim($data['name'] ?? '');
        $desc = $data['description'] ?? '';
        $uid  = $_SESSION['user_id'];
        if (!$name) { echo json_encode(['error'=>'نام کلاس الزامی است']); exit; }
        if ($id) {
            $s=$conn->prepare("UPDATE exam_classes SET name=?,description=? WHERE id=?");
            $s->bind_param("ssi",$name,$desc,$id); $s->execute(); $s->close();
            echo json_encode(['success'=>true,'message'=>'کلاس ویرایش شد','id'=>$id]);
        } else {
            $s=$conn->prepare("INSERT INTO exam_classes (name,description,created_by) VALUES(?,?,?)");
            $s->bind_param("ssi",$name,$desc,$uid); $s->execute();
            echo json_encode(['success'=>true,'message'=>'کلاس ایجاد شد','id'=>$conn->insert_id]);
            $s->close();
        }
        break;

    case 'delete':
        $id=intval($data['id']??0);
        $conn->prepare("DELETE FROM exam_class_members WHERE class_id=?")->execute() || null;
        $d1=$conn->prepare("DELETE FROM exam_class_members WHERE class_id=?"); $d1->bind_param("i",$id); $d1->execute(); $d1->close();
        $d2=$conn->prepare("DELETE FROM exam_classes WHERE id=?"); $d2->bind_param("i",$id); $d2->execute(); $d2->close();
        echo json_encode(['success'=>true,'message'=>'کلاس حذف شد']);
        break;

    case 'add_members':
        $class_id  = intval($data['class_id'] ?? 0);
        $user_ids  = $data['user_ids'] ?? [];
        $product_id= intval($data['product_id'] ?? 0);
        if (!$class_id) { echo json_encode(['error'=>'شناسه کلاس نامعتبر']); exit; }
        $added = 0;
        // افزودن از محصول
        if ($product_id) {
            $sync=$conn->prepare("INSERT IGNORE INTO exam_class_members (class_id,user_id) SELECT ?,user_id FROM user_purchases WHERE product_id=?");
            $sync->bind_param("ii",$class_id,$product_id); $sync->execute();
            $added += $sync->affected_rows; $sync->close();
        }
        // افزودن مستقیم
        if (!empty($user_ids)) {
            $ins=$conn->prepare("INSERT IGNORE INTO exam_class_members (class_id,user_id) VALUES(?,?)");
            foreach ($user_ids as $uid) {
                $uid=intval($uid); if(!$uid) continue;
                $ins->bind_param("ii",$class_id,$uid); if($ins->execute()) $added++;
            }
            $ins->close();
        }
        echo json_encode(['success'=>true,'message'=>"$added عضو اضافه شد"]);
        break;

    case 'remove_member':
        $class_id = intval($data['class_id']??0);
        $user_id  = intval($data['user_id']??0);
        $s=$conn->prepare("DELETE FROM exam_class_members WHERE class_id=? AND user_id=?");
        $s->bind_param("ii",$class_id,$user_id); $s->execute(); $s->close();
        echo json_encode(['success'=>true,'message'=>'عضو حذف شد']);
        break;

    case 'set_exam_access':
        // اتصال آزمون به کلاس یا محصول
        $exam_id = intval($data['exam_id'] ?? 0);
        $rules   = $data['rules'] ?? []; // [{type:'class',ref_id:1},{type:'product',ref_id:5}]
        if (!$exam_id) { echo json_encode(['error'=>'شناسه آزمون نامعتبر']); exit; }
        // حذف قبلی‌ها
        $del=$conn->prepare("DELETE FROM exam_access_rules WHERE exam_id=?");
        $del->bind_param("i",$exam_id); $del->execute(); $del->close();
        $ins=$conn->prepare("INSERT IGNORE INTO exam_access_rules (exam_id,type,ref_id) VALUES(?,?,?)");
        $added=0;
        foreach ($rules as $rule) {
            $type = in_array($rule['type']??'',['class','product','user']) ? $rule['type'] : null;
            $ref  = intval($rule['ref_id']??0);
            if (!$type || !$ref) continue;
            $ins->bind_param("isi",$exam_id,$type,$ref); if($ins->execute()) $added++;
        }
        $ins->close();
        // sync شرکت‌کنندگان از قوانین جدید
        $syncQ=$conn->query("SELECT type,ref_id FROM exam_access_rules WHERE exam_id=$exam_id");
        $syncIns=$conn->prepare("INSERT IGNORE INTO exam_participants (exam_id,user_id) VALUES(?,?)");
        while ($rule=$syncQ->fetch_assoc()) {
            if ($rule['type']==='class') {
                $members=$conn->query("SELECT user_id FROM exam_class_members WHERE class_id={$rule['ref_id']}");
                while ($m=$members->fetch_assoc()) { $syncIns->bind_param("ii",$exam_id,$m['user_id']); $syncIns->execute(); }
            } elseif ($rule['type']==='product') {
                $buyers=$conn->query("SELECT user_id FROM user_purchases WHERE product_id={$rule['ref_id']}");
                while ($b=$buyers->fetch_assoc()) { $syncIns->bind_param("ii",$exam_id,$b['user_id']); $syncIns->execute(); }
            } elseif ($rule['type']==='user') {
                $uid=$rule['ref_id']; $syncIns->bind_param("ii",$exam_id,$uid); $syncIns->execute();
            }
        }
        $syncIns->close();
        echo json_encode(['success'=>true,'message'=>"$added قانون دسترسی ذخیره و شرکت‌کنندگان sync شدند"]);
        break;

    case 'get_exam_access':
        $exam_id=intval($_GET['exam_id']??0);
        $rows=$conn->query("SELECT * FROM exam_access_rules WHERE exam_id=$exam_id")->fetch_all(MYSQLI_ASSOC);
        echo json_encode($rows);
        break;

    default:
        echo json_encode(['error'=>'عملیات نامعتبر']);
}
