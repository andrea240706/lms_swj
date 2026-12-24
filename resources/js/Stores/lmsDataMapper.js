import * as adminData from '@/Components/Lms/Roles/Admin/adminData';
import * as waliData from '@/Components/Lms/Roles/WaliKelas/waliKelasData';
import * as kepsekData from '@/Components/Lms/Roles/Kepsek/kepsekData';
import * as guruData from '@/Components/Lms/Roles/Guru/mapelGuruData';
import * as siswaData from '@/Components/Lms/Roles/Siswa/mapelData';

const replaceArray = (target, items) => {
    target.splice(0, target.length, ...items);
};

const assignObject = (target, changes) => {
    Object.keys(target).forEach((key) => {
        if (!(key in changes)) {
            delete target[key];
        }
    });
    Object.assign(target, changes);
};

const formatDate = (value) => {
    if (!value) {
        return '-';
    }
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) {
        return value;
    }
    return date.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};

const shortTime = (value) => (value ? String(value).slice(0, 5) : '');

const timeRange = (start, end) => {
    if (!start && !end) {
        return '-';
    }
    return `${shortTime(start)} - ${shortTime(end)} WIB`;
};

const firstOr = (items, fallback = null) => (items && items.length ? items[0] : fallback);

const groupBy = (items, key) => {
    return items.reduce((acc, item) => {
        const groupKey = item[key];
        if (groupKey === null || groupKey === undefined) {
            return acc;
        }
        acc[groupKey] = acc[groupKey] || [];
        acc[groupKey].push(item);
        return acc;
    }, {});
};

const roleLabel = (roleKey) => {
    const map = {
        siswa: 'siswa',
        student: 'siswa',
        guru: 'guru',
        teacher: 'guru',
        wali_kelas: 'wali',
        wali: 'wali',
        kepsek: 'kepsek',
        principal: 'kepsek',
        admin: 'admin',
    };
    return map[roleKey] || roleKey;
};

const attendanceSummary = (studentId, attendances) => {
    const records = attendances.filter((item) => item.student_id === studentId);
    const counts = { hadir: 0, sakit: 0, izin: 0, alpa: 0 };
    records.forEach((record) => {
        if (record.status === 'Hadir' || record.status === 'Terlambat') {
            counts.hadir += 1;
        } else if (record.status === 'Sakit') {
            counts.sakit += 1;
        } else if (record.status === 'Izin') {
            counts.izin += 1;
        } else if (record.status === 'Alpa') {
            counts.alpa += 1;
        }
    });
    const total = records.length;
    return {
        ...counts,
        totalHari: total,
        persen: total ? Number(((counts.hadir / total) * 100).toFixed(1)) : 0,
    };
};

const latestAttendanceStatus = (studentId, attendances) => {
    const records = attendances
        .filter((item) => item.student_id === studentId)
        .sort((a, b) => (a.date < b.date ? 1 : -1));
    return records[0] || null;
};

const buildMaterial = (material) => {
    if (!material) {
        return null;
    }
    return {
        id: material.id,
        title: material.title,
        description: material.description,
        pages: '',
        size: material.files?.length ? `${material.files.length} berkas` : '',
        files: material.files || [],
    };
};

const buildAssignment = (assignment, context) => {
    if (!assignment) {
        return null;
    }
    const studentId = context?.studentId ?? null;
    const submissions = assignment.submissions || [];
    const submission = studentId
        ? submissions.find((item) => item.student_id === studentId)
        : null;
    const grade = studentId
        ? context?.studentGrades?.find(
              (item) =>
                  item.student_id === studentId &&
                  item.teaching_assignment_id === context?.teachingAssignmentId
          )
        : null;

    return {
        id: assignment.id,
        title: assignment.title,
        instructions_html: assignment.instructions_html,
        attachment_link_url: assignment.attachment_link_url,
        submission_mode: assignment.submission_mode,
        available_from: assignment.available_from,
        submission_due_at: assignment.submission_due_at,
        allow_late_submission: assignment.allow_late_submission,
        allow_revision: assignment.allow_revision,
        deadline: formatDate(assignment.submission_due_at),
        deadlineStatus: submission ? 'Sudah Dikumpulkan' : 'Tugas Aktif',
        file: assignment.files?.[0]?.original_name || null,
        fileSize: assignment.files?.[0]?.size ? `${assignment.files[0].size} bytes` : null,
        isSubmitted: Boolean(submission),
        status: submission?.score !== null && submission?.score !== undefined ? 'Dinilai' : submission ? 'Menunggu Penilaian Guru' : 'Belum Mengumpulkan',
        submittedAt: submission?.submitted_at ? formatDate(submission.submitted_at) : null,
        submittedFile: submission?.link_url || null,
        submittedLink: submission?.link_url || null,
        totalSubmitted: submissions.length,
        ungradedCount: submissions.filter((item) => item.score === null || item.score === undefined).length,
        totalStudents: context?.totalStudents ?? 0,
        grade,
    };
};

const buildVideo = (video) => {
    if (!video) {
        return null;
    }
    return {
        id: video.id,
        title: video.title,
        url: video.url,
        provider: video.provider,
        channel: video.provider || '',
        available_from: null,
    };
};

const buildGrade = (grade) => {
    if (!grade) {
        return null;
    }
    return {
        score: grade.score,
        grade: grade.predicate,
        hasScore: grade.score !== null && grade.score !== undefined,
        feedback: grade.note,
        gradedBy: 'Guru Pengampu',
        gradedAt: '-',
        status: 'Dinilai',
    };
};

const mapUsers = (users) => {
    return users.map((user) => ({
        id: user.id,
        role: roleLabel(user.role_key),
        name: user.name,
        identifier: user.username || '-',
        rombel: (user.rombels && user.rombels[0]) || roleFallback(user.role_key),
        rombelId: (user.rombel_ids && user.rombel_ids[0]) || null,
        email: user.email,
        status: user.is_active ? 'Aktif' : 'Nonaktif',
        sandiStatus: 'Sandi Mandiri',
        lastLogin: user.last_login_at ? formatDate(user.last_login_at) : 'Belum pernah login',
    }));
};

const roleFallback = (roleKey) => {
    const map = {
        guru: 'Guru Pengampu',
        wali_kelas: 'Wali Kelas',
        kepsek: 'Kepala Sekolah',
        admin: 'Administrator',
    };
    return map[roleKey] || '-';
};

const mapAcademicYears = (years) => {
    return years.map((year) => ({
        id: year.id,
        tahun: year.year,
        semester: year.semester,
        status: year.is_active ? 'Aktif' : 'Arsip',
        mulai: year.start_date || '-',
        selesai: year.end_date || '-',
        totalHariEfektif: year.effective_days,
    }));
};

const mapDepartments = (departments, rombels) => {
    return departments.map((department) => {
        const departmentRombels = rombels.filter((rombel) => rombel.department === department.code);
        return {
            id: department.id,
            code: department.code,
            name: department.name,
            tingkat: '3 Tingkat (X, XI, XII)',
            rombelCount: department.rombels_count ?? departmentRombels.length,
            siswaCount: departmentRombels.reduce((acc, rombel) => acc + (rombel.students_count || 0), 0),
            kepalaLab: department.head_of_department || '-',
        };
    });
};

const mapRombels = (rombels) => {
    return rombels.map((rombel) => ({
        id: rombel.id,
        code: rombel.name.replace(/\s+/g, '-'),
        name: rombel.name,
        jurusan: rombel.department || '-',
        tingkat: `Kelas ${rombel.grade_level}`,
        kapasitas: rombel.capacity,
        terisi: rombel.students_count,
        ruang: rombel.room || '-',
        wali: rombel.homeroom_teacher || '-',
        academicYearId: rombel.academic_year_id ?? null,
        tahunAjaran: rombel.academic_year || '-',
    }));
};

const mapSubjects = (subjects) => {
    return subjects.map((subject) => ({
        id: subject.id,
        code: subject.code,
        name: subject.name,
        jurusan: subject.department || 'Umum',
        kategori: subject.category,
        rombelTingkat: subject.target_grade === 'all' ? 'Semua Tingkat' : `Kelas ${subject.target_grade}`,
        jamPerMinggu: subject.hours_per_week,
        kkm: subject.kkm,
    }));
};

const mapTeachers = (users, assignments) => {
    return users
        .filter((user) => ['guru', 'wali'].includes(roleLabel(user.role_key)))
        .map((user) => {
            const teacherAssignments = assignments.filter((item) => item.teacher_id === user.id);
            return {
                id: user.id,
                name: user.name,
                nip: user.username || '-',
                bidang: teacherAssignments[0]?.department_name
                    || teacherAssignments[0]?.subject_category
                    || 'Guru Pengampu',
            };
        });
};

const mapRooms = (rombels, assignments, schedules) => {
    const rooms = new Set();
    rombels.forEach((rombel) => rombel.room && rooms.add(rombel.room));
    assignments.forEach((assignment) => assignment.room && rooms.add(assignment.room));
    schedules.forEach((schedule) => schedule.room && rooms.add(schedule.room));
    return Array.from(rooms);
};

const mapPlottingWali = (rombels) => {
    return rombels.map((rombel) => ({
        id: rombel.id,
        rombel: rombel.name,
        jurusan: rombel.department || '-',
        tingkat: `Kelas ${rombel.grade_level}`,
        waliName: rombel.homeroom_teacher || 'Belum Terplot',
        nip: rombel.homeroom_teacher_username || '-',
        homeroomTeacherId: rombel.homeroom_teacher_id ?? null,
        siswaCount: rombel.students_count,
        ruang: rombel.room || '-',
        status: rombel.homeroom_teacher_id ? 'Terplot' : 'Belum Terplot',
        academicYearId: rombel.academic_year_id ?? null,
        tahunAjaran: rombel.academic_year || '-',
    }));
};

const mapPlottingGuru = (assignments) => {
    const grouped = assignments.reduce((acc, assignment) => {
        const key = `${assignment.teacher_id}:${assignment.academic_year_id ?? 'none'}`;
        acc[key] = acc[key] || {
            id: key,
            guruName: assignment.teacher || '-',
            nip: assignment.teacher_username || '-',
            academicYearId: assignment.academic_year_id ?? null,
            tahunAjaran: assignment.academic_year || '-',
            mapelSet: new Set(),
            rombelSet: new Set(),
            totalJam: 0,
            ruangSet: new Set(),
        };
        acc[key].mapelSet.add(assignment.subject);
        acc[key].rombelSet.add(assignment.rombel);
        acc[key].totalJam += Number(assignment.hours_per_week) || 0;
        if (assignment.room) {
            acc[key].ruangSet.add(assignment.room);
        }
        return acc;
    }, {});

    return Object.values(grouped).map((item) => ({
        id: item.id,
        guruName: item.guruName,
        nip: item.nip,
        academicYearId: item.academicYearId,
        tahunAjaran: item.tahunAjaran,
        mapel: Array.from(item.mapelSet).filter(Boolean).join(', '),
        rombelList: Array.from(item.rombelSet).filter(Boolean),
        totalJam: item.totalJam,
        ruang: Array.from(item.ruangSet).join(', ') || '-',
    }));
};

const mapSchedules = (schedules) => {
    return schedules.map((schedule) => ({
        id: schedule.id,
        academicYearId: schedule.academic_year_id ?? null,
        teachingAssignmentId: schedule.teaching_assignment_id ?? null,
        ta: schedule.academic_year || '-',
        hari: schedule.day,
        jamKe: schedule.time_slot,
        mapel: schedule.subject || '-',
        rombel: schedule.rombel || '-',
        guru: schedule.teacher || '-',
        ruang: schedule.room || '-',
        status: schedule.status || 'Terjadwal',
    }));
};

const mapSystemSettings = (settings, activeYear) => {
    const merged = {
        tahunAjaranAktif: activeYear,
        maxUploadMb: 15,
        maintenanceMode: false,
        sessionTimeoutMinutes: 60,
        allowedExtensions: ['PDF', 'DOCX', 'PPTX', 'ZIP', 'JPG', 'PNG', 'MP4'],
        serverTimezone: 'Asia/Jakarta (WIB)',
        backupSchedule: 'Harian otomatis pukul 02:00 WIB',
        lastBackupTime: '-',
        dapodikStatus: 'Tersinkron Penuh',
        terakhirSinkron: '-',
    };

    if (settings.maintenance_mode !== undefined) {
        merged.maintenanceMode = settings.maintenance_mode === '1' || settings.maintenance_mode === 'true';
    }
    if (settings.max_upload_mb) {
        merged.maxUploadMb = Number(settings.max_upload_mb);
    }
    if (settings.session_timeout_minutes) {
        merged.sessionTimeoutMinutes = Number(settings.session_timeout_minutes);
    }
    if (settings.server_timezone) {
        merged.serverTimezone = settings.server_timezone;
    }

    return merged;
};

const buildAdminStats = (users, rombels, subjects, schedules, activeYear) => {
    return {
        totalSiswa: users.filter((user) => roleLabel(user.role_key) === 'siswa').length,
        totalGuru: users.filter((user) => roleLabel(user.role_key) === 'guru').length,
        totalWaliKelas: users.filter((user) => roleLabel(user.role_key) === 'wali').length,
        totalRombel: rombels.length,
        totalMapel: subjects.length,
        jadwalTerverifikasi: schedules.length,
        konflikJadwal: 0,
        tahunAjaranAktif: activeYear,
        terakhirSinkronDapodik: '-',
        statusSinkron: 'Tersinkron Penuh',
    };
};

const resolveWaliContext = (data) => {
    const contextUser = data.context_user;
    const waliUser = contextUser && contextUser.role_key === 'wali_kelas' ? contextUser : null;

    let rombel = null;
    if (waliUser) {
        rombel = data.rombels.find(
            (item) => item.homeroom_teacher_id === waliUser.id || waliUser.rombels.includes(item.name)
        );
    }

    if (!rombel) {
        rombel = data.rombels.find((item) => item.homeroom_teacher_id) || data.rombels[0] || null;
    }

    const students = rombel
        ? data.users.filter(
              (user) =>
                  roleLabel(user.role_key) === 'siswa' &&
                  Array.isArray(user.rombels) &&
                  user.rombels.includes(rombel.name)
          )
        : [];

    return { waliUser, rombel, students };
};

const buildWaliInfo = (rombel, waliUser, students) => {
    if (!rombel) {
        return null;
    }
    const lakiLaki = students.filter((student) => student.gender === 'L').length;
    return {
        id: rombel.id,
        code: rombel.name.replace(/\s+/g, '-'),
        name: rombel.name,
        jurusan: rombel.department_name || rombel.department || '-',
        tingkat: `Kelas ${rombel.grade_level}`,
        tahunAjaran: rombel.academic_year ? rombel.academic_year.split(' • ')[0] : '-',
        semester: rombel.academic_year ? rombel.academic_year.split(' • ')[1] || '-' : '-',
        waliKelas: rombel.homeroom_teacher || waliUser?.name || '-',
        nipWali: rombel.homeroom_teacher_username || waliUser?.username || '-',
        ruangHomebase: rombel.room || '-',
        ketuaKelas: '-',
        wakilKetua: '-',
        totalSiswa: students.length,
        lakiLaki,
        perempuan: students.length - lakiLaki,
        targetKehadiran: 90,
    };
};

const buildWaliSchedule = (rombelName, schedules) => {
    return schedules
        .filter((schedule) => schedule.rombel === rombelName)
        .map((schedule) => ({
            jam: `${shortTime(schedule.start_time)} – ${shortTime(schedule.end_time)}`,
            kegiatan: schedule.subject || '-',
            lokasi: schedule.room || '-',
            pengampu: schedule.teacher || '-',
            status: 'mendatang',
        }));
};

const buildWaliSubjects = (rombelName, assignments) => {
    return assignments
        .filter((assignment) => assignment.rombel === rombelName)
        .map((assignment) => ({
            code: (assignment.subject_code || assignment.subject || '').toLowerCase(),
            name: assignment.subject || '-',
            kkm: assignment.subject_kkm ?? 75,
            guru: assignment.teacher || '-',
            category: assignment.subject_category || '-',
        }));
};

const buildWaliStudents = (students, rombel, data) => {
    return students.map((student, index) => {
        const summary = attendanceSummary(student.id, data.attendances);
        const latest = latestAttendanceStatus(student.id, data.attendances);
        const grades = {};
        data.student_grades
            .filter((grade) => grade.student_id === student.id)
            .forEach((grade) => {
                const assignment = data.teaching_assignments.find(
                    (item) => item.id === grade.teaching_assignment_id
                );
                if (assignment?.subject_code) {
                    grades[assignment.subject_code.toLowerCase()] = grade.score;
                }
            });

        const logs = data.counseling_logs
            .filter((log) => log.student_id === student.id)
            .map((log) => ({
                date: formatDate(log.date),
                type: log.type,
                note: log.note,
                action: log.action || '-',
            }));

        const average =
            Object.values(grades).filter((value) => typeof value === 'number').reduce((acc, value) => acc + value, 0) /
            Math.max(Object.keys(grades).length, 1);
        const earlyWarning = summary.alpa >= 3 || average < 65;

        return {
            id: student.id,
            noAbsen: index + 1,
            nisn: student.username || '-',
            name: student.name,
            gender: student.gender || '-',
            avatar: `https://ui-avatars.com/api/?name=${encodeURIComponent(student.name)}&background=E8E6E0&color=333333`,
            parentName: student.parent_name || '-',
            parentRelation: student.parent_relation || '-',
            parentPhone: student.parent_phone || '-',
            address: student.address || '-',
            statusBerkas: student.document_status || 'Lengkap',
            presensiHariIni: latest?.status || 'Hadir',
            keteranganPresensi: latest?.note || '',
            earlyWarning,
            earlyWarningReason: earlyWarning
                ? summary.alpa >= 3
                    ? 'Alpa 3 hari atau lebih'
                    : 'Rata-rata nilai di bawah 65'
                : '',
            rekapPresensi: summary,
            grades,
            counselingLogs: logs,
        };
    });
};

const buildKepsekOverview = (users, rombels, attendances, journals, assignments, activeYear) => {
    const totalSiswa = users.filter((user) => roleLabel(user.role_key) === 'siswa').length;
    const totalGuru = users.filter((user) => roleLabel(user.role_key) === 'guru').length;
    const totalHadir = attendances.filter((item) => item.status === 'Hadir' || item.status === 'Terlambat').length;
    const totalAttendance = attendances.length;
    const journalTertib = journals.filter((item) => item.journal_status === 'Tertib Terisi').length;
    const totalJp = assignments.reduce((acc, item) => acc + (Number(item.hours_per_week) || 0), 0);

    return {
        tahunAjaran: activeYear,
        totalSiswa,
        totalGuru,
        totalRombel: rombels.length,
        kbmPercentage: '0%',
        sesiBerjalanCount: `0 dari ${assignments.length} Sesi`,
        guruHadirCount: `${totalGuru} dari ${totalGuru} Guru`,
        guruHadirPct: '100%',
        siswaHadirCount: totalHadir,
        siswaHadirPct: totalAttendance ? `${((totalHadir / totalAttendance) * 100).toFixed(1)}%` : '0%',
        siswaSakitCount: attendances.filter((item) => item.status === 'Sakit').length,
        siswaIzinCount: attendances.filter((item) => item.status === 'Izin').length,
        siswaAlpaCount: attendances.filter((item) => item.status === 'Alpa').length,
        jurnalTertibPct: journals.length ? `${((journalTertib / journals.length) * 100).toFixed(1)}%` : '0%',
        totalJpSekolah: `${totalJp} JP`,
    };
};

const buildMajors = (departments, rombels) => {
    return departments.map((department) => {
        const departmentRombels = rombels.filter((rombel) => rombel.department === department.code);
        const siswaCount = departmentRombels.reduce((acc, rombel) => acc + (rombel.students_count || 0), 0);
        return {
            jur: `${department.name} (${department.code})`,
            rombel: `${departmentRombels.length} Rombel`,
            guru: `${department.head_of_department ? 1 : 0} Guru`,
            siswa: siswaCount,
            hadir: '100%',
            kbmPct: '100%',
            sesiInfo: `${departmentRombels.length}/${departmentRombels.length} Sesi Terlaksana`,
            lab: '-',
        };
    });
};

const buildKbmTingkat = (rombels, attendances) => {
    const levels = ['10', '11', '12'];
    const labels = {
        '10': 'Kelas X (Fase E - Dasar Kejuruan)',
        '11': 'Kelas XI (Fase F - Konsentrasi Keahlian)',
        '12': 'Kelas XII (Fase F - Pendalaman & PKL)',
    };

    return levels.map((level) => {
        const levelRombels = rombels.filter((rombel) => String(rombel.grade_level) === level);
        const levelRombelIds = levelRombels.map((rombel) => rombel.id);
        const levelAttendances = attendances.filter((item) => levelRombelIds.includes(item.rombel_id));
        const hadir = levelAttendances.filter((item) => item.status === 'Hadir' || item.status === 'Terlambat').length;
        const siswaCount = levelRombels.reduce((acc, rombel) => acc + (rombel.students_count || 0), 0);
        const total = levelAttendances.length;
        return {
            tingkat: labels[level],
            rombelCount: levelRombels.length,
            siswaCount,
            kbmStatus: `${levelRombels.length}/${levelRombels.length} Sesi Terlaksana`,
            kbmPct: '100%',
            presensiPct: total ? `${((hadir / total) * 100).toFixed(1)}%` : '0%',
            hadir,
            sakit: levelAttendances.filter((item) => item.status === 'Sakit').length,
            izin: levelAttendances.filter((item) => item.status === 'Izin').length,
            alpa: levelAttendances.filter((item) => item.status === 'Alpa').length,
        };
    });
};

const buildTeacherSupervision = (users, assignments, journals, schedules) => {
    return users
        .filter((user) => roleLabel(user.role_key) === 'guru')
        .map((user) => {
            const teacherAssignments = assignments.filter((item) => item.teacher_id === user.id);
            const teacherJournals = journals
                .filter((item) => item.teacher_id === user.id)
                .sort((a, b) => (a.date < b.date ? 1 : -1));
            const latestJournal = teacherJournals[0];
            const totalMeetings = schedules.filter((schedule) =>
                teacherAssignments.some((assignment) => assignment.id === schedule.teaching_assignment_id)
            ).length;

            return {
                id: user.id,
                name: user.name,
                nip: user.username || '-',
                mapel: Array.from(new Set(teacherAssignments.map((item) => item.subject).filter(Boolean))).join(', ') || '-',
                jur: teacherAssignments[0]?.subject_category || '-',
                jp: teacherAssignments.reduce((acc, item) => acc + (Number(item.hours_per_week) || 0), 0),
                completedMeetings: totalMeetings,
                totalMeetings: totalMeetings,
                journalStatus: latestJournal?.journal_status || 'Belum Terisi',
                lastJournalTopic: latestJournal?.topic || '-',
                lastJournalDate: latestJournal ? formatDate(latestJournal.date) : '-',
                moduleStatus: latestJournal?.module_status || 'Belum Lengkap',
                evaluasi: latestJournal?.evaluation || '-',
            };
        });
};

const buildStudentMapel = (data) => {
    const contextUser = data.context_user;
    if (!contextUser || roleLabel(contextUser.role_key) !== 'siswa') {
        return [];
    }
    const rombelNames = contextUser.rombels || [];
    const assignments = data.teaching_assignments.filter((assignment) =>
        rombelNames.includes(assignment.rombel)
    );

    const materialsByMeeting = groupBy(data.materials, 'meeting_id');
    const videosByMeeting = groupBy(data.meeting_videos, 'meeting_id');
    const assignmentsByMeeting = groupBy(data.assignments, 'meeting_id');
    const meetingsByAssignment = groupBy(data.meetings, 'teaching_assignment_id');

    const palettes = [
        { badgeColor: 'bg-sage-light text-sage-dark border-[#C8DFCD]', heroBg: 'hero-sage', iconBg: 'bg-sage-light text-sage-dark' },
        { badgeColor: 'bg-blossom-light text-blossom-dark border-[#F3C6C6]', heroBg: 'hero-blossom', iconBg: 'bg-blossom-light text-blossom-dark' },
        { badgeColor: 'bg-sky-light text-sky-dark border-[#C6DDF3]', heroBg: 'hero-sky', iconBg: 'bg-sky-light text-sky-dark' },
        { badgeColor: 'bg-amberpastel-light text-amberpastel-dark border-[#FCE3B8]', heroBg: 'hero-amberpastel', iconBg: 'bg-amberpastel-light text-amberpastel-dark' },
        { badgeColor: 'bg-lavender-light text-lavender-dark border-[#DCD3F0]', heroBg: 'hero-lavender', iconBg: 'bg-lavender-light text-lavender-dark' },
    ];

    return assignments.map((assignment, index) => {
        const palette = palettes[index % palettes.length];
        const assignmentMeetings = meetingsByAssignment[assignment.id] || [];
        const schedule = data.schedules.find(
            (item) => item.teaching_assignment_id === assignment.id
        );

        const meetings = assignmentMeetings.map((meeting) => {
            const meetingMaterials = materialsByMeeting[meeting.id] || [];
            const meetingVideos = videosByMeeting[meeting.id] || [];
            const meetingAssignments = assignmentsByMeeting[meeting.id] || [];
            return {
                id: meeting.id,
                teaching_assignment_id: meeting.teaching_assignment_id,
                number: meeting.number,
                title: meeting.title,
                date: formatDate(meeting.date),
                time: timeRange(meeting.start_time, meeting.end_time),
                status: meeting.status || 'Mendatang',
                isLocked: Boolean(meeting.is_locked),
                summary: meeting.summary,
                materi: buildMaterial(firstOr(meetingMaterials)),
                tugas: buildAssignment(firstOr(meetingAssignments), {
                    studentId: contextUser.id,
                    studentGrades: data.student_grades,
                    teachingAssignmentId: assignment.id,
                    totalStudents: 0,
                }),
                nilai: buildGrade(
                    data.student_grades.find(
                        (grade) =>
                            grade.student_id === contextUser.id &&
                            grade.teaching_assignment_id === assignment.id
                    )
                ),
                video: buildVideo(firstOr(meetingVideos)),
            };
        });

        const completedMeetings = meetings.filter((meeting) => meeting.status === 'Selesai').length;

        return {
            id: (assignment.subject_code || assignment.subject || `mapel-${assignment.id}`).toLowerCase(),
            name: assignment.subject || '-',
            shortName: assignment.subject || '-',
            code: assignment.subject_code || '-',
            category: assignment.subject_category || '-',
            teacher: assignment.teacher || '-',
            teacherRole: `Guru ${assignment.subject_category || 'Pengampu'}`,
            teacherAvatar: `https://ui-avatars.com/api/?name=${encodeURIComponent(assignment.teacher || 'Guru')}&background=E8E6E0&color=333333`,
            room: assignment.room || '-',
            dayTime: schedule ? `${schedule.day}, ${shortTime(schedule.start_time)} - ${shortTime(schedule.end_time)} WIB` : '-',
            semester: assignment.academic_year || '-',
            ...palette,
            progress: meetings.length ? Math.round((completedMeetings / meetings.length) * 100) : 0,
            completedMeetings,
            totalMeetings: meetings.length,
            meetings,
        };
    });
};

const buildGuruMapel = (data) => {
    const contextUser = data.context_user;
    if (!contextUser || roleLabel(contextUser.role_key) !== 'guru') {
        return [];
    }
    const assignments = data.teaching_assignments.filter(
        (assignment) => assignment.teacher_id === contextUser.id
    );

    const materialsByMeeting = groupBy(data.materials, 'meeting_id');
    const videosByMeeting = groupBy(data.meeting_videos, 'meeting_id');
    const assignmentsByMeeting = groupBy(data.assignments, 'meeting_id');
    const meetingsByAssignment = groupBy(data.meetings, 'teaching_assignment_id');

    const palettes = [
        { badgeColor: 'bg-sage-light text-sage-dark border-[#C8DFCD]', heroBg: 'hero-sage', iconBg: 'bg-sage-light text-sage-dark' },
        { badgeColor: 'bg-blossom-light text-blossom-dark border-[#F3C6C6]', heroBg: 'hero-blossom', iconBg: 'bg-blossom-light text-blossom-dark' },
        { badgeColor: 'bg-sky-light text-sky-dark border-[#C6DDF3]', heroBg: 'hero-sky', iconBg: 'bg-sky-light text-sky-dark' },
        { badgeColor: 'bg-amberpastel-light text-amberpastel-dark border-[#FCE3B8]', heroBg: 'hero-amberpastel', iconBg: 'bg-amberpastel-light text-amberpastel-dark' },
        { badgeColor: 'bg-lavender-light text-lavender-dark border-[#DCD3F0]', heroBg: 'hero-lavender', iconBg: 'bg-lavender-light text-lavender-dark' },
    ];

    const bySubject = assignments.reduce((acc, assignment) => {
        const key = assignment.subject_id;
        acc[key] = acc[key] || { assignments: [], subject: assignment.subject, code: assignment.subject_code, category: assignment.subject_category, kkm: assignment.subject_kkm };
        acc[key].assignments.push(assignment);
        return acc;
    }, {});

    return Object.values(bySubject).map((group, index) => {
        const palette = palettes[index % palettes.length];
        const rombelNames = group.assignments.map((assignment) => assignment.rombel).filter(Boolean);
        const assignmentIds = group.assignments.map((assignment) => assignment.id);
        const allMeetings = assignmentIds.flatMap((id) => meetingsByAssignment[id] || []);
        const schedule = data.schedules.find((item) => assignmentIds.includes(item.teaching_assignment_id));

        const meetings = allMeetings.map((meeting) => {
            const meetingMaterials = materialsByMeeting[meeting.id] || [];
            const meetingVideos = videosByMeeting[meeting.id] || [];
            const meetingAssignments = assignmentsByMeeting[meeting.id] || [];
            const assignment = group.assignments.find((item) => item.id === meeting.teaching_assignment_id);
            const rombelStudents = data.users.filter(
                (user) =>
                    roleLabel(user.role_key) === 'siswa' &&
                    Array.isArray(user.rombels) &&
                    user.rombels.includes(meeting.rombel)
            );
            return {
                id: meeting.id,
                teaching_assignment_id: meeting.teaching_assignment_id,
                number: meeting.number,
                title: meeting.title,
                date: formatDate(meeting.date),
                time: timeRange(meeting.start_time, meeting.end_time),
                status: meeting.status || 'Mendatang',
                isLocked: Boolean(meeting.is_locked),
                rombel: meeting.rombel,
                summary: meeting.summary,
                materi: buildMaterial(firstOr(meetingMaterials)),
                tugas: buildAssignment(firstOr(meetingAssignments), {
                    teachingAssignmentId: assignment?.id,
                    totalStudents: rombelStudents.length,
                }),
                video: buildVideo(firstOr(meetingVideos)),
                students: rombelStudents.map((student) => ({
                    id: student.id,
                    name: student.name,
                    nisn: student.username,
                })),
            };
        });

        const completedMeetings = meetings.filter((meeting) => meeting.status === 'Selesai').length;
        const totalStudents = data.users.filter(
            (user) =>
                roleLabel(user.role_key) === 'siswa' &&
                Array.isArray(user.rombels) &&
                user.rombels.some((name) => rombelNames.includes(name))
        ).length;

        return {
            id: (group.code || `mapel-${index}`).toLowerCase(),
            name: group.subject || '-',
            shortName: group.subject || '-',
            code: group.code || '-',
            category: group.category || '-',
            room: schedule?.room || group.assignments[0]?.room || '-',
            dayTime: schedule ? `${schedule.day}, ${shortTime(schedule.start_time)} - ${shortTime(schedule.end_time)} WIB` : '-',
            semester: group.assignments[0]?.academic_year || '-',
            ...palette,
            totalStudents,
            completedMeetings,
            totalMeetings: meetings.length,
            rombel: rombelNames,
            kkm: group.kkm ?? 75,
            meetings,
        };
    });
};

/**
 * Menyuntikkan data LMS dari database ke seluruh data module frontend.
 * Dipanggil sekali di Dashboard.vue sebelum komponen anak di-mount.
 */
export const applyLmsData = (payload) => {
    const data = payload || {};
    const users = data.users || [];
    const rombels = data.rombels || [];
    const subjects = data.subjects || [];
    const schedules = data.schedules || [];
    const assignments = data.teaching_assignments || [];
    const departments = data.departments || [];
    const academicYears = data.academic_years || [];
    const attendances = data.attendances || [];
    const journals = data.teacher_journals || [];

    const activeYearRow = academicYears.find((year) => year.is_active) || academicYears[0];
    const activeYear = activeYearRow
        ? `${activeYearRow.year} • ${activeYearRow.semester}`
        : '-';

    // ---------- ADMIN ----------
    replaceArray(adminData.initialUsersList, mapUsers(users));
    replaceArray(adminData.masterTahunAjaran, mapAcademicYears(academicYears));
    replaceArray(adminData.masterJurusan, mapDepartments(departments, rombels));
    replaceArray(adminData.masterRombel, mapRombels(rombels));
    replaceArray(adminData.masterMapel, mapSubjects(subjects));
    replaceArray(adminData.masterGuruList, mapTeachers(users, assignments));
    replaceArray(adminData.masterRuanganList, mapRooms(rombels, assignments, schedules));
    replaceArray(adminData.initialPlottingWali, mapPlottingWali(rombels));
    replaceArray(adminData.initialPlottingGuruMapel, mapPlottingGuru(assignments));
    replaceArray(adminData.initialJadwalMingguan, mapSchedules(schedules));
    assignObject(adminData.adminStats, buildAdminStats(users, rombels, subjects, schedules, activeYear));
    assignObject(adminData.initialSystemSettings, mapSystemSettings(data.system_settings || {}, activeYear));

    // ---------- WALI KELAS ----------
    const wali = resolveWaliContext({ ...data, users, rombels });
    if (wali.rombel) {
        const info = buildWaliInfo(wali.rombel, wali.waliUser, wali.students);
        if (info) {
            assignObject(waliData.rombelInfo, info);
        }
        replaceArray(waliData.jadwalHariIni, buildWaliSchedule(wali.rombel.name, schedules));
        replaceArray(waliData.daftarMapelRombel, buildWaliSubjects(wali.rombel.name, assignments));
        replaceArray(waliData.daftarSiswaPerwalian, buildWaliStudents(wali.students, wali.rombel, data));
    } else {
        replaceArray(waliData.jadwalHariIni, []);
        replaceArray(waliData.daftarMapelRombel, []);
        replaceArray(waliData.daftarSiswaPerwalian, []);
    }

    // ---------- KEPSEK ----------
    assignObject(
        kepsekData.kepsekOverviewData,
        buildKepsekOverview(users, rombels, attendances, journals, assignments, activeYear)
    );
    replaceArray(kepsekData.majorsData, buildMajors(departments, rombels));
    replaceArray(kepsekData.kbmTingkatData, buildKbmTingkat(rombels, attendances));
    replaceArray(kepsekData.teacherSupervisionList, buildTeacherSupervision(users, assignments, journals, schedules));

    // ---------- SISWA ----------
    replaceArray(siswaData.initialMapelList, buildStudentMapel({ ...data, users, rombels, schedules, assignments }));

    // ---------- GURU ----------
    replaceArray(guruData.guruMapelList, buildGuruMapel({ ...data, users, rombels, schedules, assignments }));

    return {
        admin: {
            stats: adminData.adminStats,
            users: adminData.initialUsersList,
            academicYears: adminData.masterTahunAjaran,
            departments: adminData.masterJurusan,
            rombels: adminData.masterRombel,
            subjects: adminData.masterMapel,
            teachers: adminData.masterGuruList,
            rooms: adminData.masterRuanganList,
            schedules: adminData.initialJadwalMingguan,
            plottingWali: adminData.initialPlottingWali,
            plottingGuru: adminData.initialPlottingGuruMapel,
            systemSettings: adminData.initialSystemSettings,
        },
        wali: {
            info: waliData.rombelInfo,
            students: waliData.daftarSiswaPerwalian,
            schedule: waliData.jadwalHariIni,
            subjects: waliData.daftarMapelRombel,
        },
        kepsek: {
            overview: kepsekData.kepsekOverviewData,
            majors: kepsekData.majorsData,
            kbm: kepsekData.kbmTingkatData,
            teachers: kepsekData.teacherSupervisionList,
        },
        siswa: siswaData.initialMapelList,
        guru: guruData.guruMapelList,
    };
};
