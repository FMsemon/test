<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<style>
    /* สไตล์หลักของ Sidebar */
    .sidebar { 
        height: 100vh; 
        background: linear-gradient(180deg, #111424 0%, #1a1e36 100%); 
        padding-top: 20px; 
        position: fixed; 
        top: 0; 
        left: 0; 
        width: 260px; 
        z-index: 1000; 
        transition: 0.4s cubic-bezier(0.4, 0, 0.2, 1); 
        box-shadow: 4px 0 25px rgba(0,0,0,0.15); 
        border-right: 1px solid rgba(255,255,255,0.05); 
        
        /* 🎯 แก้ปัญหาเมนูทับซ้อนด้วย Flexbox */
        display: flex;
        flex-direction: column;
        overflow-y: auto; /* ให้เลื่อนสกอร์บาร์ได้ถ้าจอสั้น */
    }

    /* 🎯 ตกแต่ง Scrollbar ของ Sidebar ให้ดูเนียนตา (ไม่ให้มีแท่งเทาๆ น่าเกลียด) */
    .sidebar::-webkit-scrollbar { width: 5px; }
    .sidebar::-webkit-scrollbar-track { background: transparent; }
    .sidebar::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.1); border-radius: 10px; }
    .sidebar::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, 0.2); }

    .sidebar-brand { padding: 0 20px 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.05); margin-bottom: 20px; flex-shrink: 0; }
    .school-logo { width: 85px !important; height: 85px !important; object-fit: contain; background: white; border-radius: 50%; padding: 8px; margin-bottom: 15px; box-shadow: 0 8px 20px rgba(0,0,0,0.3), 0 0 15px rgba(78, 115, 223, 0.3); border: 2px solid rgba(255,255,255,0.1); transition: transform 0.3s ease; }
    .school-logo:hover { transform: scale(1.05) rotate(5deg); }
    
    .sidebar-heading { color: rgba(255,255,255,0.4); font-size: 0.7rem; text-transform: uppercase; letter-spacing: 1.5px; padding: 0 25px; margin-bottom: 12px; font-weight: 600; display: block; margin-top: 15px; flex-shrink: 0;}
    .sidebar a { margin: 5px 18px; border-radius: 12px; color: rgba(255,255,255,0.6); text-decoration: none; padding: 12px 20px; display: flex; align-items: center; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); font-weight: 400; flex-shrink: 0; }
    .sidebar a i { width: 25px; font-size: 1.15rem; margin-right: 15px; transition: transform 0.3s ease; }
    .sidebar a:hover:not(.active) { background: rgba(255,255,255,0.05); color: #fff; transform: translateX(6px); }
    .sidebar a.active { background: linear-gradient(135deg, #4e73df 0%, #224abe 100%); color: white; box-shadow: 0 6px 15px rgba(78, 115, 223, 0.4); font-weight: 500; }
    
    /* 🎯 จัดการปุ่มออกจากระบบใหม่ให้ดันลงไปล่างสุดแบบฉลาดๆ */
    .logout-box { 
        margin-top: auto; /* ตัวหลักที่ดันเมนูนี้ลงไปล่างสุด */
        padding-bottom: 25px; 
        padding-top: 20px;
        width: 100%; 
        flex-shrink: 0;
    }
    .logout-box a:hover { background: rgba(231, 74, 59, 0.1); color: #e74a3b !important; }

    /* แอนิเมชันและแถบโหลด (เหมือนเดิม) */
    .top-loading-bar { position: fixed; top: 0; left: 0; width: 100%; height: 3px; background: linear-gradient(90deg, #1cc88a, #4e73df, #f6c23e); background-size: 200% 100%; z-index: 9999; transform-origin: left; animation: loadBar 0.8s ease-in-out forwards, shimmer 2s linear infinite; }
    @keyframes loadBar { 0% { transform: scaleX(0); opacity: 1; } 80% { transform: scaleX(0.8); opacity: 1; } 100% { transform: scaleX(1); opacity: 0; } }
    @keyframes shimmer { 0% { background-position: 100% 0; } 100% { background-position: -100% 0; } }
    body { animation: fadeInPage 0.4s ease-out forwards; opacity: 0; }
    @keyframes fadeInPage { 0% { opacity: 0; } 100% { opacity: 1; } }
    body.page-leaving { animation: fadeOutPage 0.3s ease-out forwards; }
    @keyframes fadeOutPage { 0% { opacity: 1; } 100% { opacity: 0; } }
    #student-section { scroll-margin-top: 100px; }
</style>

<div class="top-loading-bar"></div>

<div class="sidebar">
    <div class="sidebar-brand">
        <img src="images/Logo.png" class="school-logo" alt="Logo">
        <h5 class="text-white mt-2 mb-0 fw-bold" style="letter-spacing: 0.5px;">โรงเรียนอนุบาลเลย</h5>
        <small class="text-white-50" style="font-size: 0.75rem;">School Intelligence</small>
    </div>
    
    <div class="sidebar-heading">Main Menu</div>
    
    <a href="index.php" class="<?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">
        <i class="fa-solid fa-table-columns"></i> แผงควบคุม (Dashboard)
    </a>
    <a href="index.php#student-section">
        <i class="fa-solid fa-users"></i> ข้อมูลนักเรียน
    </a>
    
    <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
        <div class="sidebar-heading">Management</div>
        <a href="manage_teachers.php" class="<?php echo ($current_page == 'manage_teachers.php') ? 'active' : ''; ?>">
            <i class="fa-solid fa-chalkboard-user"></i> บุคลากรครู
        </a>
        <a href="manage_classrooms.php" class="<?php echo ($current_page == 'manage_classrooms.php') ? 'active' : ''; ?>">
            <i class="fa-solid fa-school"></i> ประจำชั้น/จัดห้อง
        </a>
        <a href="manage_subjects.php" class="<?php echo ($current_page == 'manage_subjects.php') ? 'active' : ''; ?>">
            <i class="fa-solid fa-book-bookmark"></i> หลักสูตร/รายวิชา
        </a>
    <?php endif; ?>

    <div class="sidebar-heading">Academic</div>
    
    <a href="grade_entry.php" class="<?php echo ($current_page == 'grade_entry.php') ? 'active' : ''; ?>">
        <i class="fa-solid fa-award"></i> บันทึกผลการเรียน
    </a>
    
    <div class="logout-box">
        <a href="logout.php" class="text-danger border-0 fw-medium" onclick="return confirm('คุณต้องการออกจากระบบใช่หรือไม่?');">
            <i class="fa-solid fa-arrow-right-from-bracket"></i> ออกจากระบบ
        </a>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const navLinks = document.querySelectorAll('.sidebar a');
    navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            const targetUrl = this.getAttribute('href');
            if (!targetUrl || targetUrl === 'logout.php' || this.hasAttribute('target')) return; 
            
            if (targetUrl.includes('#')) {
                const currentUrlPath = window.location.pathname;
                const linkUrlPath = targetUrl.split('#')[0];
                
                if (currentUrlPath.endsWith(linkUrlPath) || linkUrlPath === '') {
                    e.preventDefault();
                    const targetId = targetUrl.split('#')[1];
                    const targetElement = document.getElementById(targetId);
                    if (targetElement) {
                        targetElement.scrollIntoView({ behavior: 'smooth' });
                    }
                    return;
                }
            }

            e.preventDefault(); 
            document.body.classList.add('page-leaving');
            setTimeout(() => { window.location.href = targetUrl; }, 300);
        });
    });
});
</script>