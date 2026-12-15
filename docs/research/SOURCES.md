# Sumber Riset - Thethingscorner

**Tanggal akses:** 15 Desember 2026

**Aturan:** `primary` berarti teks resmi, dokumentasi resmi, paper, atau artefak project. `secondary` berarti abstrak, TOC, potongan, atau ringkasan pihak ketiga. Depth mengikuti skala L1–L4 di `README.md`.

## 1. Artefak project

| Kode | Artefak | Dipakai untuk |
|---|---|---|
| P1 | `docs/PRD Fase 1 - The Things Corner.md` v0.3, 10 Desember 2026 | 31 FR ringkas, 18 BR, 6 metrik, asumsi, pertanyaan terbuka |
| P2 | `docs/plan-revisi-fase-1-2026-12-10.md` | D-38..D-47, delta schema, roadmap Phase A-E |
| P3 | `docs/decisions.md` v0.17, 14 Desember 2026 | D-01..D-55 |
| P4 | `docs/technical-design-fase-1.md` v0.1, 6 November 2026 | Arsitektur, route, service, state, deployment |
| P5 | `docs/erd.md` v0.6, 16 November 2026 | ERD target awal, relasi, index, enum |
| P6 | `docs/superpowers/specs/2026-12-14-reviews-reports-design.md` | Desain review/laporan, disetujui 15 Desember 2026 |
| P7 | `../Handoff Document/context-handoff.md` | Status implementasi, 330 test, insiden Neon |
| P8 | `project-management/client-docs/Dokumen Requirement & Design Final - The Things Corner.docx` | 92 FR, 184 AC, 32 constraint, 40 BR, 32 UC |
| P9 | `docs/ai/PROJECT_STATE.md`, `docs/ai/GAPS.md` | Status fitur, blocker, gap |
| P10 | Migration, model, service, route, config | 35 migration, StockService/StockMovement, constraint, SQLite test |

## 2. Standar, panduan resmi, dan paper

### Requirements dan discovery

- **[S1]** ISO/IEC/IEEE 29148:2018, *Systems and software engineering: Life cycle processes: Requirements engineering*. https://www.iso.org/standard/72089.html. Primary untuk abstrak/metadata, secondary untuk isi klausul. Depth L2.
- **[S2]** IEEE Computer Society, *SWEBOK Guide v4.0, Chapter 1: Software Requirements*. https://www.computer.org/education/bodies-of-knowledge/software-engineering/topics. Primary untuk TOC/ringkasan. Depth L2.
- **[S3]** NASA, *Systems Engineering Handbook, Appendix C: How to Write a Good Requirement*. https://www.nasa.gov/reference/appendix-c-how-to-write-a-good-requirement. Primary. Depth L3.
- **[S4]** Karl Wiegers dan Joy Beatty, *Software Requirements*, 3rd ed., Microsoft Press, 2013. https://www.pearson.com/en-us/subject-catalog/p/software-requirements/P200000000686/9780735679627. Secondary untuk TOC/preview. Depth L2.
- **[S5]** Ian Sommerville, *Software Engineering*, 10th ed., Pearson, 2015. https://software-engineering-book.com/. Secondary untuk TOC/potongan. Depth L2.
- **[S6]** IIBA, *A Guide to the Business Analysis Body of Knowledge* v3, Requirements Classification Schema. https://www.iiba.org/knowledgehub/the-business-analysis-standard/4-implementing-business-analysis/4-4-understanding-requirements-and-designs. Primary untuk halaman resmi. Depth L2.
- **[S7]** IIBA, *The Business Analysis Standard* v2.0A dan BABOK v3, Data Flow Diagrams/Interviews. https://www.iiba.org/globalassets/business-analysis-resources/the-business-analysis-standard/files/the-business-analysis-standard.pdf. Primary untuk potongan. Depth L2.
- **[S8]** Agile Business Consortium, *What is MoSCoW Prioritization?* https://www.agilebusiness.org/resource/what-is-moscow-prioritization. Primary. Depth L3.
- **[S9]** ISO 31000:2018, *Risk management: Guidelines*. https://www.iso.org/standard/31000. Primary untuk halaman, secondary untuk isi. Depth L2.
- **[S10]** Ken Schwaber dan Jeff Sutherland, *The Scrum Guide 2020*. https://scrumguides.org/docs/scrumguide/v2020/2020-Scrum-Guide-US.pdf. Primary. Depth L3.
- **[S11]** Kerry Rodden, Hilary Hutchinson, Xin Fu, *Measuring the User Experience on a Large Scale*, CHI 2010. https://dl.acm.org/doi/10.1145/1753326.1753687. Primary untuk abstrak/kerangka. Depth L2.
- **[S12]** Baymard Institute, *Cart and Checkout Usability Research* dan *Cart Abandonment Rate*. https://baymard.com/research/checkout-usability; https://baymard.com/lists/cart-abandonment-rate. Primary untuk halaman publik. Depth L2.
- **[S12b]** Baymard, *Current State of Checkout UX*. https://baymard.com/research-articles/current-state-of-checkout-ux. Primary. Depth L2.

### Use case, AC, dan pemodelan

- **[S13]** Alistair Cockburn, *Writing Effective Use Cases*, Addison-Wesley, 2001. Extract: https://www.ifi.uzh.ch/dam/jcr:00000000-25a0-3d08-0000-00000ce96422/weuc_extract.pdf. Primary untuk extract. Depth L2.
- **[S14]** Object Management Group, *Unified Modeling Language 2.5.1*, Desember 2017. https://www.omg.org/spec/UML/2.5.1/. Primary untuk TOC/potongan. Depth L2.
- **[S15]** Martin Fowler, *GivenWhenThen*, 2013. https://martinfowler.com/bliki/GivenWhenThen.html. Primary. Depth L3.
- **[S16]** Bill Wake, *INVEST in Good Stories, and SMART Tasks*, 2003. https://xp123.com/articles/invest-in-good-stories-and-smart-tasks/. Primary. Depth L3.
- **[S17]** Ed Yourdon, *Just Enough Structured Analysis*, 2006. https://zimmer.fresnostate.edu/~sasanr/Teaching-Material/SAD/JESA.pdf. Primary untuk chapter 9/18. Depth L2.

### Data dan database

- **[S18]** E. F. Codd, *A Relational Model of Data for Large Shared Data Banks*, CACM 13(6), 1970. https://doi.org/10.1145/362384.362685. Primary untuk abstrak/normalisasi. Depth L2.
- **[S19]** PostgreSQL 18, *5.5 Constraints*. https://www.postgresql.org/docs/18/ddl-constraints.html. Primary. Depth L3.
- **[S20]** PostgreSQL 18, *13.2 Transaction Isolation*. https://www.postgresql.org/docs/18/transaction-iso.html. Primary. Depth L3.
- **[S21]** PostgreSQL 18, *13.3 Explicit Locking*. https://www.postgresql.org/docs/18/explicit-locking.html. Primary. Depth L3.
- **[S22]** PostgreSQL 18, *8.5 Date/Time Types*. https://www.postgresql.org/docs/18/datatype-datetime.html. Primary. Depth L3.
- **[S23]** PostgreSQL 18, *8.2 Monetary Types*. https://www.postgresql.org/docs/18/datatype-money.html. Primary. Depth L3.
- **[S24]** PostgreSQL 18, *11.8 Partial Indexes*. https://www.postgresql.org/docs/18/indexes-partial.html. Primary. Depth L3.
- **[S25]** PostgreSQL 18, *CREATE INDEX*, *ALTER TABLE*, *5.7 Modifying Tables*. https://www.postgresql.org/docs/18/sql-createindex.html; https://www.postgresql.org/docs/18/sql-altertable.html; https://www.postgresql.org/docs/18/ddl-alter.html. Primary untuk potongan. Depth L2.
- **[S26]** Bill Karwin, *SQL Antipatterns*, Pragmatic Bookshelf, 2010. https://pragprog.com/titles/bksqla/sql-antipatterns/. Secondary untuk TOC/bab. Depth L2.
- **[S27]** Martin Fowler, *Audit Log*, *Event Sourcing*, *Domain Event*, *Parallel Change*; Fowler/Sadalage, *Evolutionary Database Design*. https://martinfowler.com/eaaDev/AuditLog.html; https://martinfowler.com/eaaDev/EventSourcing.html; https://martinfowler.com/eaaDev/DomainEvent.html; https://martinfowler.com/bliki/ParallelChange.html; https://martinfowler.com/articles/evodb.html. Primary. Depth L3.
- **[S28]** Martin Kleppmann, *Designing Data-Intensive Applications*, O'Reilly, 2017. https://www.oreilly.com/library/view/designing-data-intensive-applications/9781491903063/. Secondary untuk TOC/bab 7 dan 11. Depth L2.
- **[S29]** David Harel, *Statecharts: A Visual Formalism for Complex Systems*, 1987. https://doi.org/10.1016/0167-6423(87)90035-9. Primary untuk abstrak/potongan. Depth L2.
- **[S30]** OWASP, *Logging Cheat Sheet* dan *Top 10:2025 A09*. https://cheatsheetseries.owasp.org/cheatsheets/Logging_Cheat_Sheet; https://owasp.org/Top10/2025/en/A09_2025-Security_Logging_and_Alerting_Failures. Primary. Depth L3.
- **[S31]** Microsoft Learn, *Event Sourcing pattern*. https://learn.microsoft.com/en-us/azure/architecture/patterns/event-sourcing. Primary. Depth L2.
- **[S32]** Laravel, *Database: Migrations*, Laravel 13.x. https://laravel.com/docs/13.x/migrations. Primary. Depth L2.

## 3. Catatan keterbatasan

- ISO 29148 dan ISO 31000 berbayar; yang dibaca hanya halaman/abstrak resmi. Klaim pasal tertentu harus dicek ke salinan resmi sebelum dipakai di laporan akademik final.
- Buku Sommerville, Wiegers, Cockburn, Karwin, Kleppmann, dan Codd dibaca lewat TOC/preview/potongan, bukan seluruh teks. Sumber ditandai secondary.
- Tidak ada wawancara client baru. Semua pernyataan tentang kebutuhan client adalah asumsi sampai dikonfirmasi.
- Angka test/status mengikuti dokumen 14–15 Desember 2026; test tidak dijalankan ulang saat riset.
- Database Neon tidak diakses saat riset; temuan schema berasal dari migration/model/service/dokumen.
