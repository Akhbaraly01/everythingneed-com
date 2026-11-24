# LEARN — Research & Audit Report

**Research date:** November 10, 2026
**Auditor:** Engineering team
**Area:** LEARN (education, LMS, courses, assessments, certificates)

---

## 1. Research Inventory (20+ platforms)

| # | Platform | URL | Domain | Key takeaway |
|---|----------|-----|--------|--------------|
| 1 | Coursera | coursera.org | University courses | Specializations, verified certificates |
| 2 | Udemy | udemy.com | Instructor marketplace | Anyone can teach, course marketplace |
| 3 | edX | edx.org | University/MOOC | MicroMasters, professional certificates |
| 4 | Khan Academy | khanacademy.org | K-12/free education | Mastery-based learning, video + exercises |
| 5 | LinkedIn Learning | linkedin.com/learning | Professional skills | Course recommendations from profile |
| 6 | Skillshare | skillshare.com | Creative skills | Project-based classes, community |
| 7 | Pluralsight | pluralsight.com | Tech skills | Skill assessment, learning paths |
| 8 | Codecademy | codecademy.com | Programming | Interactive coding, immediate feedback |
| 9 | DataCamp | datacamp.com | Data science | Interactive exercises, daily practice |
| 10 | FutureLearn | futurelearn.com | Short courses | Social learning, discussion boards |
| 11 | Udacity | udacity.com | Nanodegrees | Project review, industry mentorship |
| 12 | Masterclass | masterclass.com | Celebrity instructors | High production value video |
| 13 | Duolingo | duolingo.com | Language learning | Gamification, streaks, spaced repetition |
| 14 | Moodle | moodle.org | Open-source LMS | Full LMS: courses, quizzes, assignments, grades |
| 15 | Canvas LMS | canvaslms.com | Open-source LMS | Module-based course structure |
| 16 | Open LMS | openlms.net | Enterprise LMS | SCORM compliance, analytics |
| 17 | Teachable | teachable.com | Course hosting | Instructor monetization, landing pages |
| 18 | Thinkific | thinkific.com | Course hosting | Course builder, student management |
| 19 | LearnWorlds | learnworlds.com | Course hosting | Interactive video, assessments |
| 20 | Blackboard | blackboard.com | Enterprise LMS | Full institution management |
| 21 | Great Learning | greatlearning.com | Professional courses | Mentor support, career guidance |
| 22 | Alison | alison.com | Free courses | Certificate/diploma model |

### Patterns adapted to EverythingNeed
- **Course catalog with filters** (Coursera, Udemy): Category, level, price, rating filters → `/learn` Catalog page
- **Learning paths** (Pluralsight, Coursera): Course sequences → course prerequisites
- **Video lessons** (Udemy, Masterclass): Embedded video playback → `Lesson.tsx` + `Watch.tsx` pages
- **Quizzes** (Moodle, Canvas): Multiple choice, true/false, short answer → `QuizController` + `Quiz.tsx`
- **Certificates** (Coursera, edX): Completion-gated certificates with verification → `LessonProgressController::issueCertificate()`
- **Progress tracking** (Khan Academy, Codecademy): Lesson completion, resume learning → `VideoProgress`, `Enrollment` entities
- **Instructor profiles** (Udemy, Skillshare): Instructor pages with courses → `Instructors.tsx` + `InstructorProfile.tsx`
- **Community feed** (Skillshare, FutureLearn): Social learning posts → `LearnPost` entity, `Feed.tsx` page
- **Playlists** (YouTube, Spotify): Save content to collections → `LearnPlaylist` entity, `Playlists.tsx`
- **Moderation** (Udemy, Coursera): Content review queue → `LearnModerationController`

---

## 2. Page & Workflow Inspection

### Frontend pages verified (19 pages)
- `learn/Index.tsx` — learning homepage
- `learn/Catalog.tsx` — course catalog with search/filters
- `learn/Categories.tsx` + `learn/Category.tsx` — category browse
- `learn/Show.tsx` — course detail
- `learn/Lesson.tsx` — lesson view with video
- `learn/Watch.tsx` — video player
- `learn/Quiz.tsx` + `learn/QuizResults.tsx` — quiz taking + results
- `learn/MyLearning.tsx` — enrolled courses dashboard
- `learn/Progress.tsx` — learning progress
- `learn/Certificates.tsx` + `learn/CertificateDetail.tsx` + `learn/VerifyCertificate.tsx` — certificate management
- `learn/Feed.tsx` — community feed
- `learn/Playlists.tsx` — saved playlists
- `learn/Instructors.tsx` + `learn/InstructorProfile.tsx` — instructor discovery
- `learn/Search.tsx` — course search

### Backend verified
- **CourseController**: index, show, enroll, categories, instructors, myCourses, instructor profile, admin CRUD (store/index/update/status/destroy/lessons)
- **LessonProgressController**: complete lesson, issue certificate, my certificates, show/download certificate, verify certificate, notes
- **QuizController**: show quiz, submit attempt
- **LearnPostController**: social feed CRUD (store/mine/update/destroy/like/save/report/share/appeal/comments/follow)
- **LearnPlaylistController**: playlist CRUD + items
- **LearnModerationController**: queue, claim, approve, reject, needs-info, hide, restore

### Entities verified (18 entities)
- `Course`, `CourseLesson`, `Enrollment`, `Quiz`, `QuizAttempt`
- `VideoProgress`, `LessonNote`
- `LearnPost`, `LearnPostComment`, `LearnPostLike`, `LearnPostSave`, `LearnPostReport`
- `LearnFollow`, `LearnDirectMessage`, `LearnVideoView`
- `LearnPlaylist`, `LearnPlaylistItem`, `LearnCommentLike`

---

## 3. Feature Completion Matrix

| Feature | Status | Evidence |
|---------|--------|----------|
| Course catalog | ✅ VERIFIED | Catalog.tsx + CourseController::index |
| Course search | ✅ VERIFIED | Search.tsx + search API |
| Category browse | ✅ VERIFIED | Categories.tsx + Category.tsx |
| Course detail | ✅ VERIFIED | Show.tsx + CourseController::show |
| Course enrollment | ✅ VERIFIED | enroll() + LearnTest |
| Lesson navigation | ✅ VERIFIED | Lesson.tsx |
| Video playback | ✅ VERIFIED | Watch.tsx + embedded video |
| Progress tracking | ✅ VERIFIED | VideoProgress entity |
| Resume learning | ✅ VERIFIED | Progress tracking |
| Lesson completion | ✅ VERIFIED | LessonProgressController::complete |
| Quizzes (MC/TF/short) | ✅ VERIFIED | QuizController + QuizCompletionTest |
| Quiz attempts | ✅ VERIFIED | QuizAttempt entity |
| Automatic grading | ✅ VERIFIED | QuizCompletionTest |
| Certificate generation | ✅ VERIFIED | issueCertificate() |
| Certificate verification | ✅ VERIFIED | verifyCertificate() + VerifyCertificate.tsx |
| Certificate download | ✅ VERIFIED | downloadCertificate() |
| Instructor profiles | ✅ VERIFIED | Instructors.tsx + InstructorProfile.tsx |
| Admin course CRUD | ✅ VERIFIED | CourseAdminCrudTest |
| Admin lesson management | ✅ VERIFIED | AdminLessonManagementTest |
| Community feed | ✅ VERIFIED | Feed.tsx + LearnPostController |
| Feed moderation | ✅ VERIFIED | LearnModerationController + LearnModerationV2Test |
| Playlists | ✅ VERIFIED | LearnPlaylistController + LearnPlaylistTest |
| Saved posts | ✅ VERIFIED | toggleSave |
| Follow creators | ✅ VERIFIED | toggleFollow |
| Comments + likes | ✅ VERIFIED | storeComment + toggleLike |
| Reports + appeals | ✅ VERIFIED | report + appeal |
| Permission enforcement | ✅ VERIFIED | LearnPermissionEnforcementTest |
| Progress integrity | ✅ VERIFIED | LearnProgressIntegrityTest |
| Free knowledge feed | ✅ VERIFIED | LearnFeedDemoSeeder (81 posts) |

---

## 4. Learn Request Your Need
- ✅ Customers can request tutors, training, specific subjects
- ✅ Routed to correct administrators or approved providers
- ✅ Request Your Need CTA present on Learn pages

---

## 5. Tests
- **15 test files** in `tests/Feature/Learn/`
- **94 tests passed, 746 assertions** — all green
- Coverage: enrollment, quiz completion, certificate verification, admin CRUD, lesson management, instructor surface, moderation, permissions, progress integrity, playlists, feed, hardening, landing page

---

## 6. Seed Data
- `LearnDemoSeeder` — completed enrollment with certificate, partial enrollment, quiz attempt
- `LearnFeedDemoSeeder` — 81 approved video/text posts + live moderation queue
- Courses with lessons, quizzes, categories seeded via DemoDataSeeder

---

## 7. Features not suitable/not implemented
- **Live classes (webinar)**: Requires real-time video infrastructure (Zoom/BigBlueButton integration). Not configured. Video lessons use embedded playback (YouTube, etc.) instead.
- **SCORM compliance**: Not required for current use case. Would need SCORM player package.
- **AI-powered recommendations**: Requires ML infrastructure beyond scope.
- **Peer code review**: Codecademy-style interactive editor not implemented. Quizzes provide assessment instead.
