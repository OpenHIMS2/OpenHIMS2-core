<?php

namespace Database\Seeders;

/**
 * Investigations, coded to LOINC — a different system from every other box here,
 * and the right one: LOINC codes the question asked ("what is the serum
 * creatinine?"), ICD-10-CM codes the disease. An investigation is a question.
 *
 * A LOINC code names a specific measurement, so a term must be pinned to the one
 * the lab actually reports: "Serum Creatinine" is 2160-0, mass per volume in
 * serum or plasma, not the molar or the urine variant. Where the clinic orders a
 * bundle rather than an analyte, the panel code is used (Full Blood Count is the
 * CBC panel, 58410-2), because that is what is ordered and what comes back.
 */
class InvestigationSeeder extends CodedTerminologySeeder
{
    /** @var array<int, array{0: string, 1: string, 2: string}> term, code, official display */
    private const TESTS = [

        // Haematology
        ['Full Blood Count',            '58410-2', 'CBC panel - Blood by Automated count'],
        ['Haemoglobin',                 '718-7',   'Hemoglobin [Mass/volume] in Blood'],
        ['White Cell Count',            '6690-2',  'Leukocytes [#/volume] in Blood by Automated count'],
        ['Platelet Count',              '777-3',   'Platelets [#/volume] in Blood by Automated count'],
        ['ESR',                         '30341-2', 'Erythrocyte [Sedimentation Rate] in Blood'],
        ['CRP',                         '1988-5',  'C reactive protein [Mass/volume] in Serum or Plasma'],
        ['Serum Ferritin',              '2276-4',  'Ferritin [Mass/volume] in Serum or Plasma'],
        ['INR',                         '6301-6',  'INR in Platelet poor plasma by Coagulation assay'],

        // Renal and electrolytes
        ['Serum Creatinine',            '2160-0',  'Creatinine [Mass/volume] in Serum or Plasma'],
        ['eGFR',                        '33914-3', 'Glomerular filtration rate [Volume Rate/Area] in Serum or Plasma by Creatinine-based formula (MDRD)/1.73 sq M'],
        ['Blood Urea',                  '3094-0',  'Urea nitrogen [Mass/volume] in Serum or Plasma'],
        ['Serum Sodium',                '2951-2',  'Sodium [Moles/volume] in Serum or Plasma'],
        ['Serum Potassium',             '2823-3',  'Potassium [Moles/volume] in Serum or Plasma'],
        ['Serum Calcium',               '17861-6', 'Calcium [Mass/volume] in Serum or Plasma'],
        ['Serum Uric Acid',             '3084-1',  'Urate [Mass/volume] in Serum or Plasma'],

        // Diabetes
        ['Fasting Blood Sugar',         '1558-6',  'Fasting glucose [Mass/volume] in Serum or Plasma'],
        ['Postprandial Blood Sugar',    '1521-4',  'Glucose [Mass/volume] in Serum or Plasma --2 hours post meal'],
        ['HbA1c',                       '4548-4',  'Hemoglobin A1c/Hemoglobin.total in Blood'],

        // Lipids
        ['Lipid Profile',               '100898-6', 'Lipid panel - Serum or Plasma'],
        ['Total Cholesterol',           '2093-3',  'Cholesterol [Mass/volume] in Serum or Plasma'],
        ['HDL Cholesterol',             '2085-9',  'Cholesterol in HDL [Mass/volume] in Serum or Plasma'],
        ['LDL Cholesterol',             '13457-7', 'Cholesterol in LDL [Mass/volume] in Serum or Plasma by calculation'],
        ['Triglycerides',               '2571-8',  'Triglyceride [Mass/volume] in Serum or Plasma'],

        // Liver
        ['Liver Function Tests',        '24325-3', 'Hepatic function 2000 panel - Serum or Plasma'],
        ['ALT',                         '1742-6',  'Alanine aminotransferase [Enzymatic activity/volume] in Serum or Plasma'],
        ['AST',                         '1920-8',  'Aspartate aminotransferase [Enzymatic activity/volume] in Serum or Plasma'],
        ['Serum Bilirubin',             '1975-2',  'Bilirubin.total [Mass/volume] in Serum or Plasma'],
        ['Alkaline Phosphatase',        '6768-6',  'Alkaline phosphatase [Enzymatic activity/volume] in Serum or Plasma'],
        ['Serum Albumin',               '1751-7',  'Albumin [Mass/volume] in Serum or Plasma'],
        ['Serum Amylase',               '1798-8',  'Amylase [Enzymatic activity/volume] in Serum or Plasma'],

        // Thyroid and cardiac
        ['TSH',                         '3016-3',  'Thyrotropin [Units/volume] in Serum or Plasma'],
        ['Free T4',                     '3024-7',  'Thyroxine (T4) free [Mass/volume] in Serum or Plasma'],
        ['Troponin I',                  '10839-9', 'Troponin I.cardiac [Mass/volume] in Serum or Plasma'],

        // Urine
        ['Urine Full Report',           '24356-8', 'Urinalysis complete panel - Urine'],
        ['Urine Culture',               '630-4',   'Bacteria identified in Urine by Culture'],
        ['Urine ACR',                   '9318-7',  'Albumin/Creatinine [Mass Ratio] in Urine'],
        ['Urine Pregnancy Test',        '2106-3',  'Choriogonadotropin [Presence] in Urine'],

        // Microbiology and serology
        ['Blood Culture',               '600-7',   'Bacteria identified in Blood by Culture'],
        ['Sputum AFB',                  '11477-7', 'Microscopic observation [Identifier] in Sputum by Acid fast stain'],
        ['Malaria Film',                '32700-7', 'Microscopic observation [Identifier] in Blood by Malaria smear'],
        ['Dengue NS1 Antigen',          '91064-6', 'Dengue virus NS1 Ag [Presence] in Serum or Plasma by Immunoassay'],
        ['Dengue IgM',                  '25338-5', 'Dengue virus IgM Ab [Presence] in Serum'],
        ['HBsAg',                       '5195-3',  'Hepatitis B virus surface Ag [Presence] in Serum'],
        ['HIV Antibody',                '7918-6',  'HIV 1+2 Ab [Presence] in Serum'],

        // Imaging and cardiac studies
        ['Chest X-ray',                 '30745-4', 'XR Chest Views'],
        ['ECG',                         '11524-6', 'EKG study'],
        ['Echocardiogram',              '42148-7', 'US Heart'],
        ['Ultrasound Abdomen',          '24558-9', 'US Abdomen'],
    ];

    public function run(): void
    {
        $this->seedBox('investigations', 'loinc', self::TESTS);
    }
}
