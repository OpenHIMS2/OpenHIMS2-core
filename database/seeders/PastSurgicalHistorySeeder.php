<?php

namespace Database\Seeders;

/**
 * Past Surgical History, coded to ICD-9-CM Volume 3 (procedures).
 *
 * This is the one box not coded to ICD-10-CM, because ICD-10-CM has no procedure
 * codes — the nearest it offers is a status code ("acquired absence of
 * gallbladder"), which records the aftermath and loses the operation. See
 * config/terminology.php for why ICD-9-CM rather than ICD-10-PCS.
 *
 * Where an operation has both an open and a laparoscopic code they are separate
 * terms, because the clinician knows which one the patient had and the codes
 * distinguish them. Where the history line cannot know (a hernia repair recorded
 * years later), the "not otherwise specified" code is used deliberately — it is
 * the honest one.
 */
class PastSurgicalHistorySeeder extends CodedTerminologySeeder
{
    /** @var array<int, array{0: string, 1: string, 2: string}> term, code, official display */
    private const OPERATIONS = [

        // Abdominal
        ['Appendicectomy',                    '47.09', 'Other appendectomy'],
        ['Laparoscopic Appendicectomy',       '47.01', 'Laparoscopic appendectomy'],
        ['Cholecystectomy',                   '51.22', 'Cholecystectomy'],
        ['Laparoscopic Cholecystectomy',      '51.23', 'Laparoscopic cholecystectomy'],
        ['Inguinal Hernia Repair',            '53.00', 'Unilateral repair of inguinal hernia, not otherwise specified'],
        ['Laparotomy',                        '54.19', 'Other laparotomy'],
        ['Partial Gastrectomy',               '43.89', 'Open and other partial gastrectomy'],
        ['Colostomy',                         '46.10', 'Colostomy, not otherwise specified'],
        ['Haemorrhoidectomy',                 '49.46', 'Excision of hemorrhoids'],
        ['Splenectomy',                       '41.5',  'Total splenectomy'],

        // Cardiothoracic and vascular
        ['Coronary Artery Bypass Graft',      '36.10', 'Aortocoronary bypass for heart revascularization, not otherwise specified'],
        ['Coronary Stenting',                 '36.06', 'Insertion of non-drug-eluting coronary artery stent(s)'],
        ['Coronary Angiogram',                '88.57', 'Other and unspecified coronary arteriography'],
        ['Aortic Valve Replacement',          '35.22', 'Open and other replacement of aortic valve'],
        ['Mitral Valve Replacement',          '35.24', 'Open and other replacement of mitral valve'],
        ['Varicose Vein Surgery',             '38.59', 'Ligation and stripping of varicose veins, lower limb veins'],

        // Orthopaedic
        ['Total Hip Replacement',             '81.51', 'Total hip replacement'],
        ['Total Knee Replacement',            '81.54', 'Total knee replacement'],
        ['Knee Arthroscopy',                  '80.26', 'Arthroscopy, knee'],
        ['Fracture Fixation (ORIF)',          '79.30', 'Open reduction of fracture with internal fixation, unspecified site'],
        ['Below Knee Amputation',             '84.15', 'Other amputation below knee'],
        ['Spinal Decompression',              '03.09', 'Other exploration and decompression of spinal canal'],

        // Obstetric and gynaecological
        ['Caesarean Section',                 '74.1',  'Low cervical cesarean section'],
        ['Abdominal Hysterectomy',            '68.49', 'Other and unspecified total abdominal hysterectomy'],
        ['Laparoscopic Hysterectomy',         '68.41', 'Laparoscopic total abdominal hysterectomy'],
        ['Tubal Ligation',                    '66.39', 'Other bilateral destruction or occlusion of fallopian tubes'],

        // Urological
        ['Transurethral Prostatectomy (TURP)', '60.29', 'Other transurethral prostatectomy'],
        ['Nephrectomy',                       '55.51', 'Nephroureterectomy'],
        ['Vasectomy',                         '63.73', 'Vasectomy'],
        ['Circumcision',                      '64.0',  'Circumcision'],

        // Head, neck and eye
        ['Tonsillectomy',                     '28.2',  'Tonsillectomy without adenoidectomy'],
        ['Adenotonsillectomy',                '28.3',  'Tonsillectomy with adenoidectomy'],
        ['Total Thyroidectomy',               '06.4',  'Complete thyroidectomy'],
        ['Partial Thyroidectomy',             '06.39', 'Other partial thyroidectomy'],
        ['Septoplasty',                       '21.88', 'Other septoplasty'],
        ['Cataract Surgery with Lens Implant', '13.71', 'Insertion of intraocular lens prosthesis at time of cataract extraction, one-stage'],
        ['Phacoemulsification',               '13.41', 'Phacoemulsification and aspiration of cataract'],
        ['Craniotomy',                        '01.24', 'Other craniotomy'],
        ['Dental Extraction',                 '23.09', 'Extraction of other tooth'],

        // Breast
        ['Simple Mastectomy',                 '85.41', 'Unilateral simple mastectomy'],
    ];

    public function run(): void
    {
        $this->seedBox('past_surgical_history', 'icd9cm_procedures', self::OPERATIONS);
    }
}
