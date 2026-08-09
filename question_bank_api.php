<?php
require_once 'admin_auth.php';
checkAdminAuth();

$data   = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $_GET['action'] ?? $data['action'] ?? 'list';

switch ($action) {

    case 'list':
        $page   = max(1, intval($_GET['page'] ?? 1));
        $per    = 25;
        $offset = ($page - 1) * $per;
        $search     = trim($_GET['search']     ?? '');
        $field_id   = intval($_GET['field_id']   ?? 0);
        $subject_id = intval($_GET['subject_id'] ?? 0);
        $chapter_id = intval($_GET['chapter_id'] ?? 0);
        $topic_id   = intval($_GET['topic_id']   ?? 0);
        $diff       = trim($_GET['difficulty']   ?? '');

        $where=[]; $params=[]; $types='';
        if ($search)     { $where[]='qb.question_text LIKE ?'; $params[]="%$search%"; $types.='s'; }
        if ($field_id)   { $where[]='qb.field_id=?';   $params[]=$field_id;   $types.='i'; }
        if ($subject_id) { $where[]='qb.subject_id=?'; $params[]=$subject_id; $types.='i'; }
        if ($chapter_id) { $where[]='qb.chapter_id=?'; $params[]=$chapter_id; $types.='i'; }
        if ($topic_id)   { $where[]='qb.topic_id=?';   $params[]=$topic_id;   $types.='i'; }
        if ($diff)       { $where[]='qb.difficulty=?'; $params[]=$diff;       $types.='s'; }
        $ws = $where ? 'WHERE '.implode(' AND ',$where) : '';

        $ct=$conn->prepare("SELECT COUNT(*) c FROM question_bank qb $ws");
        if ($types) $ct->bind_param($types,...$params);
        $ct->execute();
        $total=$ct->get_result()->fetch_assoc()['c'];
        $ct->close();

        $stmt=$conn->prepare("SELECT qb.*,
            ff.name as field_name, fs.name as subject_name,
            fc.name as chapter_name, ft.name as topic_name
            FROM question_bank qb
            LEFT JOIN flashcard_fields ff   ON qb.field_id=ff.id
            LEFT JOIN flashcard_subjects fs ON qb.subject_id=fs.id
            LEFT JOIN flashcard_chapters fc ON qb.chapter_id=fc.id
            LEFT JOIN flashcard_topics ft   ON qb.topic_id=ft.id
            $ws ORDER BY qb.id DESC LIMIT ? OFFSET ?");
        $ap=array_merge($params,[$per,$offset]);
        $at=$types.'ii';
        $stmt->bind_param($at,...$ap);
        $stmt->execute();
        $rows=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        echo json_encode(['questions'=>$rows,'total'=>$total,'pages'=>ceil($total/$per),'page'=>$page]);
        break;

    case 'get':
        $id=intval($_GET['id']??0);
        $stmt=$conn->prepare("SELECT * FROM question_bank WHERE id=?");
        $stmt->bind_param("i",$id); $stmt->execute();
        echo json_encode($stmt->get_result()->fetch_assoc()?:['error'=>'یافت نشد']);
        $stmt->close();
        break;

    case 'save':
        $id         = intval($data['id'] ?? 0);
        $q          = trim($data['question_text']  ?? '');
        $qimg       = $data['question_image']  ?? '';
        $o1=$data['option_1']??''; $o2=$data['option_2']??'';
        $o3=$data['option_3']??''; $o4=$data['option_4']??'';
        $ca         = intval($data['correct_answer'] ?? 0);
        $expl       = $data['explanation']     ?? '';
        $eimg       = $data['explanation_img'] ?? '';
        $field_id   = !empty($data['field_id'])   ? intval($data['field_id'])   : null;
        $subject_id = !empty($data['subject_id']) ? intval($data['subject_id']) : null;
        $chapter_id = !empty($data['chapter_id']) ? intval($data['chapter_id']) : null;
        $topic_id   = !empty($data['topic_id'])   ? intval($data['topic_id'])   : null;
        $diff       = in_array($data['difficulty']??'',['easy','medium','hard']) ? $data['difficulty'] : 'medium';
        $src        = $data['source_exam'] ?? '';
        $yr         = !empty($data['source_year']) ? intval($data['source_year']) : null;
        $tags       = $data['tags'] ?? '';
        $uid        = $_SESSION['user_id'] ?? 0;

        if (!$q || !$ca) { echo json_encode(['error'=>'سوال و پاسخ صحیح الزامی است']); exit; }

        if ($id) {
            // UPDATE — 18 متغیر: s s s s s s i s s i i i i s s i s  i
            $stmt=$conn->prepare("UPDATE question_bank SET
                question_text=?,question_image=?,
                option_1=?,option_2=?,option_3=?,option_4=?,
                correct_answer=?,
                explanation=?,explanation_img=?,
                field_id=?,subject_id=?,chapter_id=?,topic_id=?,
                difficulty=?,source_exam=?,source_year=?,tags=?
                WHERE id=?");
            $stmt->bind_param("ssssssissiiiisssi i",
                $q,$qimg,$o1,$o2,$o3,$o4,$ca,
                $expl,$eimg,$field_id,$subject_id,$chapter_id,$topic_id,
                $diff,$src,$yr,$tags,$id);
            // فاصله اشتباه — دوباره بدون فاصله
            $stmt->close();
            $stmt=$conn->prepare("UPDATE question_bank SET
                question_text=?,question_image=?,
                option_1=?,option_2=?,option_3=?,option_4=?,
                correct_answer=?,
                explanation=?,explanation_img=?,
                field_id=?,subject_id=?,chapter_id=?,topic_id=?,
                difficulty=?,source_exam=?,source_year=?,tags=?
                WHERE id=?");
            // 18 متغیر: 6s + i + 2s + 4i + s + s + i + s + i = s s s s s s i s s i i i i s s i s i
            $stmt->bind_param("ssssssissiiiissisi",
                $q,$qimg,$o1,$o2,$o3,$o4,$ca,
                $expl,$eimg,$field_id,$subject_id,$chapter_id,$topic_id,
                $diff,$src,$yr,$tags,$id);
        } else {
            // INSERT — 18 متغیر + created_by = 19? خیر، 18 ستون
            // question_text,question_image,o1,o2,o3,o4,correct_answer,explanation,explanation_img,
            // field_id,subject_id,chapter_id,topic_id,difficulty,source_exam,source_year,tags,created_by
            // s s s s s s i s s i i i i s s i s i = 18
            $stmt=$conn->prepare("INSERT INTO question_bank
                (question_text,question_image,option_1,option_2,option_3,option_4,
                 correct_answer,explanation,explanation_img,
                 field_id,subject_id,chapter_id,topic_id,
                 difficulty,source_exam,source_year,tags,created_by)
                VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param("ssssssissiiiissisi",
                $q,$qimg,$o1,$o2,$o3,$o4,$ca,
                $expl,$eimg,$field_id,$subject_id,$chapter_id,$topic_id,
                $diff,$src,$yr,$tags,$uid);
        }
        if ($stmt->execute()) {
            echo json_encode(['success'=>true,'id'=>$id?:$conn->insert_id,'message'=>'ذخیره شد']);
        } else {
            echo json_encode(['error'=>$stmt->error]);
        }
        $stmt->close();
        break;

    case 'delete':
        $id=intval($data['id']??0);
        $s=$conn->prepare("DELETE FROM question_bank WHERE id=?");
        $s->bind_param("i",$id); $s->execute(); $s->close();
        echo json_encode(['success'=>true,'message'=>'سوال حذف شد']);
        break;

    case 'import_bulk':
        $questions  = $data['questions']  ?? [];
        $field_id   = !empty($data['field_id'])   ? intval($data['field_id'])   : null;
        $subject_id = !empty($data['subject_id']) ? intval($data['subject_id']) : null;
        $chapter_id = !empty($data['chapter_id']) ? intval($data['chapter_id']) : null;
        $topic_id   = !empty($data['topic_id'])   ? intval($data['topic_id'])   : null;
        $uid = $_SESSION['user_id'] ?? 0;
        $saved=0; $errors=[];

        $ins=$conn->prepare("INSERT INTO question_bank
            (question_text,option_1,option_2,option_3,option_4,
             correct_answer,field_id,subject_id,chapter_id,topic_id,difficulty,created_by)
            VALUES(?,?,?,?,?,?,?,?,?,?,?,?)");
        foreach ($questions as $i=>$q) {
            $qt=trim($q['question_text']??''); $ca=intval($q['correct_answer']??0);
            if(!$qt||!$ca){$errors[]="ردیف ".($i+1).": ناقص";continue;}
            $o1=$q['option_1']??''; $o2=$q['option_2']??'';
            $o3=$q['option_3']??''; $o4=$q['option_4']??'';
            $diff=in_array($q['difficulty']??'',['easy','medium','hard'])?$q['difficulty']:'medium';
            // 12 متغیر: s s s s s i i i i i s i
            $ins->bind_param("sssssiiiiisi",
                $qt,$o1,$o2,$o3,$o4,$ca,
                $field_id,$subject_id,$chapter_id,$topic_id,$diff,$uid);
            if($ins->execute()) $saved++;
            else $errors[]="ردیف ".($i+1).": ".$ins->error;
        }
        $ins->close();
        echo json_encode(['success'=>true,'saved'=>$saved,'errors'=>$errors,'message'=>"$saved سوال وارد شد"]);
        break;

    case 'add_to_exam':
        $exam_id  = intval($data['exam_id']  ?? 0);
        $bank_ids = $data['bank_ids'] ?? [];
        if(!$exam_id||empty($bank_ids)){echo json_encode(['error'=>'داده ناقص']);exit;}
        $maxQ=$conn->prepare("SELECT COALESCE(MAX(question_number),0) c FROM exam_questions WHERE exam_id=?");
        $maxQ->bind_param("i",$exam_id); $maxQ->execute();
        $nextNum=$maxQ->get_result()->fetch_assoc()['c']+1; $maxQ->close();
        $ins=$conn->prepare("INSERT INTO exam_questions
            (exam_id,question_number,question_text,option_1,option_2,option_3,option_4,
             correct_answer,difficulty,source_bank_id) VALUES(?,?,?,?,?,?,?,?,?,?)");
        $added=0;
        foreach ($bank_ids as $bid) {
            $bid=intval($bid);
            $bq=$conn->prepare("SELECT * FROM question_bank WHERE id=?");
            $bq->bind_param("i",$bid); $bq->execute();
            $brow=$bq->get_result()->fetch_assoc(); $bq->close();
            if(!$brow) continue;
            // 10 متغیر: i i s s s s s i s i
            $ins->bind_param("iisssssisi",
                $exam_id,$nextNum,
                $brow['question_text'],$brow['option_1'],$brow['option_2'],
                $brow['option_3'],$brow['option_4'],
                $brow['correct_answer'],$brow['difficulty'],$bid);
            if($ins->execute()){$added++;$nextNum++;}
        }
        $ins->close();
        $upd=$conn->prepare("UPDATE exams SET question_count=(SELECT COUNT(*) FROM exam_questions WHERE exam_id=?) WHERE id=?");
        $upd->bind_param("ii",$exam_id,$exam_id); $upd->execute(); $upd->close();
        echo json_encode(['success'=>true,'message'=>"$added سوال از بانک اضافه شد"]);
        break;

    default:
        echo json_encode(['error'=>'عملیات نامعتبر']);
}
