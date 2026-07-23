<?php

namespace Database\Seeders;

/**
 * Past Medical History, coded to ICD-10-CM.
 *
 * The conditions a patient carries into the clinic, coded to the disease itself
 * (E11.9 diabetes) rather than to a "personal history of" Z-code, because that
 * is what the box records — a condition the patient has, not an event that is
 * over. The exceptions are the two that really are over: an old infarct is
 * I25.2 "Old myocardial infarction", and treated TB is Z86.11, because in both
 * cases ICD-10-CM has a code that means exactly "this happened and is past".
 */
class PastMedicalHistorySeeder extends CodedTerminologySeeder
{
    /** @var array<int, array{0: string, 1: string, 2: string}> term, code, official display */
    private const CONDITIONS = [

        // Endocrine and metabolic
        ['Diabetes Mellitus Type 2',      'E11.9',   'Type 2 diabetes mellitus without complications'],
        ['Diabetes Mellitus Type 1',      'E10.9',   'Type 1 diabetes mellitus without complications'],
        ['Dyslipidaemia',                 'E78.5',   'Hyperlipidemia, unspecified'],
        ['Hypothyroidism',                'E03.9',   'Hypothyroidism, unspecified'],
        ['Hyperthyroidism',               'E05.90',  'Thyrotoxicosis, unspecified without thyrotoxic crisis or storm'],
        ['Obesity',                       'E66.9',   'Obesity, unspecified'],

        // Cardiovascular
        ['Hypertension',                  'I10',     'Essential (primary) hypertension'],
        ['Ischaemic Heart Disease',       'I25.9',   'Chronic ischemic heart disease, unspecified'],
        ['Old Myocardial Infarction',     'I25.2',   'Old myocardial infarction'],
        ['Heart Failure',                 'I50.9',   'Heart failure, unspecified'],
        ['Atrial Fibrillation',           'I48.91',  'Unspecified atrial fibrillation'],
        ['Rheumatic Heart Disease',       'I09.9',   'Rheumatic heart disease, unspecified'],
        ['Stroke',                        'I63.9',   'Cerebral infarction, unspecified'],
        ['Transient Ischaemic Attack',    'G45.9',   'Transient cerebral ischemic attack, unspecified'],
        ['Deep Vein Thrombosis',          'I82.409', 'Acute embolism and thrombosis of unspecified deep veins of unspecified lower extremity'],

        // Respiratory
        ['Bronchial Asthma',              'J45.909', 'Unspecified asthma, uncomplicated'],
        ['COPD',                          'J44.9',   'Chronic obstructive pulmonary disease, unspecified'],
        ['Bronchiectasis',                'J47.9',   'Bronchiectasis, uncomplicated'],
        ['Obstructive Sleep Apnoea',      'G47.33',  'Obstructive sleep apnea (adult) (pediatric)'],
        ['Allergic Rhinitis',             'J30.9',   'Allergic rhinitis, unspecified'],
        ['Past Tuberculosis',             'Z86.11',  'Personal history of tuberculosis'],

        // Renal and urological
        ['Chronic Kidney Disease',        'N18.9',   'Chronic kidney disease, unspecified'],
        ['End Stage Renal Disease',       'N18.6',   'End stage renal disease'],
        ['Renal Stones',                  'N20.0',   'Calculus of kidney'],
        ['Recurrent Urinary Tract Infection', 'N39.0', 'Urinary tract infection, site not specified'],
        ['Benign Prostatic Hyperplasia',  'N40.0',   'Benign prostatic hyperplasia without lower urinary tract symptoms'],

        // Gastrointestinal and hepatic
        ['Peptic Ulcer Disease',          'K27.9',   'Peptic ulcer, site unspecified, unspecified as acute or chronic, without hemorrhage or perforation'],
        ['GORD',                          'K21.9',   'Gastro-esophageal reflux disease without esophagitis'],
        ['Chronic Gastritis',             'K29.70',  'Gastritis, unspecified, without bleeding'],
        ['Irritable Bowel Syndrome',      'K58.9',   'Irritable bowel syndrome, unspecified'],
        ['Gallstones',                    'K80.20',  'Calculus of gallbladder without cholecystitis without obstruction'],
        ['Liver Cirrhosis',               'K74.60',  'Unspecified cirrhosis of liver'],
        ['Chronic Hepatitis B',           'B18.1',   'Chronic viral hepatitis B without delta-agent'],
        ['Chronic Hepatitis C',           'B18.2',   'Chronic viral hepatitis C'],

        // Haematological and infectious
        ['Anaemia',                       'D64.9',   'Anemia, unspecified'],
        ['Iron Deficiency Anaemia',       'D50.9',   'Iron deficiency anemia, unspecified'],
        ['Thalassaemia',                  'D56.9',   'Thalassemia, unspecified'],
        ['Dengue Fever',                  'A90',     'Dengue fever [classical dengue]'],
        ['Malaria',                       'B54',     'Unspecified malaria'],
        ['HIV Infection',                 'B20',     'Human immunodeficiency virus [HIV] disease'],

        // Musculoskeletal
        ['Osteoarthritis',                'M19.90',  'Unspecified osteoarthritis, unspecified site'],
        ['Rheumatoid Arthritis',          'M06.9',   'Rheumatoid arthritis, unspecified'],
        ['Gout',                          'M10.9',   'Gout, unspecified'],
        ['Osteoporosis',                  'M81.0',   'Age-related osteoporosis without current pathological fracture'],

        // Neurological and psychiatric
        ['Epilepsy',                      'G40.909', 'Epilepsy, unspecified, not intractable, without status epilepticus'],
        ['Migraine',                      'G43.909', 'Migraine, unspecified, not intractable, without status migrainosus'],
        // ICD-10-CM retired the plain G20 in 2024: Parkinson's now has to say
        // whether there is dyskinesia and whether there are fluctuations. A
        // history line never says, and G20.A1 is the code that means precisely
        // "neither was mentioned" — so it is the honest default, not a guess.
        ["Parkinson's Disease",           'G20.A1',  "Parkinson's disease without dyskinesia, without mention of fluctuations"],
        ['Dementia',                      'F03.90',  'Unspecified dementia, unspecified severity, without behavioral disturbance, psychotic disturbance, mood disturbance, and anxiety'],
        ['Depression',                    'F32.9',   'Major depressive disorder, single episode, unspecified'],
        ['Anxiety Disorder',              'F41.9',   'Anxiety disorder, unspecified'],
        ['Bipolar Disorder',              'F31.9',   'Bipolar disorder, unspecified'],
        ['Schizophrenia',                 'F20.9',   'Schizophrenia, unspecified'],

        // Skin, eye and ENT
        ['Psoriasis',                     'L40.9',   'Psoriasis, unspecified'],
        ['Eczema',                        'L20.9',   'Atopic dermatitis, unspecified'],
        ['Glaucoma',                      'H40.9',   'Unspecified glaucoma'],
        ['Cataract',                      'H26.9',   'Unspecified cataract'],
        ['Hearing Loss',                  'H91.90',  'Unspecified hearing loss, unspecified ear'],

        // Malignancy
        ['Cancer (specify)',              'C80.1',   'Malignant (primary) neoplasm, unspecified'],
    ];

    public function run(): void
    {
        $this->seedBox('past_medical_history', 'icd10cm', self::CONDITIONS);
    }
}
