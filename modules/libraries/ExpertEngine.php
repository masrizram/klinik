<?php
require_once __DIR__ . '/Database.php';

class ExpertEngine {
    private $db;
    private $symptoms = [];
    private $diseases = [];
    private $rules = [];
    private $contradictions = [];
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->loadKnowledgeBase();
    }
    
    /**
     * Load semua data dari database
     */
    private function loadKnowledgeBase() {
        // Load symptoms
        $stmt = $this->db->query("SELECT * FROM symptoms WHERE is_active = 1");
        $this->symptoms = $stmt->fetchAll();
        
        // Load diseases
        $stmt = $this->db->query("SELECT * FROM diseases WHERE is_active = 1");
        $this->diseases = $stmt->fetchAll();
        
        // Load contradictions
        $stmt = $this->db->query("SELECT symptom_id_a, symptom_id_b FROM symptom_contradictions");
        $this->contradictions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Load rules dengan gejala
        $stmt = $this->db->query("
            SELECT r.id as rule_id, r.rule_code, r.disease_id, r.description,
                   rs.symptom_id, s.symptom_name, s.symptom_type, s.weight
            FROM rules r
            JOIN rule_symptoms rs ON r.id = rs.rule_id
            JOIN symptoms s ON rs.symptom_id = s.id
            WHERE r.is_active = 1 AND s.is_active = 1
            ORDER BY r.id
        ");
        $ruleData = $stmt->fetchAll();
        
        // Kelompokkan rules
        foreach ($ruleData as $row) {
            if (!isset($this->rules[$row['rule_id']])) {
                $this->rules[$row['rule_id']] = [
                    'id' => $row['rule_id'],
                    'rule_code' => $row['rule_code'],
                    'disease_id' => $row['disease_id'],
                    'description' => $row['description'],
                    'symptoms' => []
                ];
            }
            $this->rules[$row['rule_id']]['symptoms'][] = [
                'id' => $row['symptom_id'],
                'name' => $row['symptom_name'],
                'type' => $row['symptom_type'] ?? 'minor',
                'weight' => $row['weight'] ?? 1.0
            ];
        }
    }
    
    /**
     * Diagnosa menggunakan Forward Chaining
     * @param array $selectedSymptomIds ID gejala yang dipilih user
     * @param string $anamnesis Teks anamnesis/keluhan tambahan (opsional)
     * @return array Hasil diagnosa
     */
    public function diagnose($selectedSymptomIds, $anamnesis = '') {
        $matchedDiseases = [];
        $matchedRules = [];
        $usedRules = [];
        $selectedSet = array_flip($selectedSymptomIds);
        
        // Analisis anamnesis untuk mendeteksi gejala tambahan
        $anamnesisDetectedIds = [];
        $anamnesisSymptomIds = [];
        if (!empty(trim($anamnesis))) {
            $anamnesisSymptomIds = $this->analyzeAnamnesis($anamnesis);
            
            // Filter anamnesis symptoms: only add those that don't contradict selected symptoms
            foreach ($anamnesisSymptomIds as $symptomId) {
                $isValid = true;
                if (isset($contradictionMap[$symptomId])) {
                    foreach ($contradictionMap[$symptomId] as $conflictId) {
                        if (isset($selectedSet[$conflictId])) {
                            $isValid = false;
                            break;
                        }
                    }
                }
                
                if ($isValid && !isset($selectedSet[$symptomId])) {
                    $selectedSet[$symptomId] = true;
                    $selectedSymptomIds[] = $symptomId;
                    $anamnesisDetectedIds[] = $symptomId;
                }
            }
        }
        
        // Build contradiction lookup: for each symptom, what does it conflict with?
        $contradictionMap = $this->buildContradictionMap();
        
        // FORWARD CHAINING: Cek setiap rule dengan weighted partial matching
        foreach ($this->rules as $ruleId => $rule) {
            $ruleSymptomIds = array_column($rule['symptoms'], 'id');
            $totalRuleSymptoms = count($ruleSymptomIds);
            
            if ($totalRuleSymptoms === 0) continue;
            
            $matchedCount = 0;
            $matchedWeight = 0;
            $totalWeight = 0;
            $allMajorMatched = true;
            $ruleHasMajor = false;
            $matchedSymptomIds = [];
            
            foreach ($rule['symptoms'] as $symptom) {
                $symptomId = $symptom['id'];
                $type = $symptom['type'] ?? 'minor';
                $weight = $symptom['weight'] ?? 1.0;
                $totalWeight += $weight;
                
                if ($type === 'mayor') {
                    $ruleHasMajor = true;
                }
                
                if (isset($selectedSet[$symptomId])) {
                    $matchedCount++;
                    $matchedWeight += $weight;
                    $matchedSymptomIds[] = $symptomId;
                } else {
                    if ($type === 'mayor') {
                        $allMajorMatched = false;
                    }
                }
            }
            
            // Major symptoms are mandatory
            if ($ruleHasMajor && !$allMajorMatched) {
                continue;
            }
            
            $matchPercentage = $totalWeight > 0 ? ($matchedWeight / $totalWeight) * 100 : 0;
            
            // Threshold adaptif:
            // - Rule 2 gejala butuh kecocokan >= 70% (efektif harus 2/2 = 100%).
            // - Rule >= 3 gejala butuh >= 55% (mis. 2/3 = 66,7% sudah dianggap kuat).
            // Gejala MAYOR tetap wajib (dicek di atas). Ini menekan false-negative
            // tanpa menambah false-positive secara berarti.
            $minMatches = $totalRuleSymptoms >= 2 ? 2 : 1;
            $threshold = $totalRuleSymptoms >= 3 ? 55 : 70;
            if ($matchPercentage >= $threshold && $matchedCount >= $minMatches) {
                $diseaseId = $rule['disease_id'];
                
                // Cari informasi penyakit
                $diseaseInfo = null;
                foreach ($this->diseases as $disease) {
                    if ($disease['id'] == $diseaseId) {
                        $diseaseInfo = $disease;
                        break;
                    }
                }
                
                if ($diseaseInfo) {
                    if (!isset($matchedDiseases[$diseaseId])) {
                        $matchedDiseases[$diseaseId] = [
                            'disease_id' => $diseaseId,
                            'disease_code' => $diseaseInfo['disease_code'],
                            'disease_name' => $diseaseInfo['disease_name'],
                            'description' => $diseaseInfo['description'],
                            'solution' => $diseaseInfo['solution'],
                            'prevention' => $diseaseInfo['prevention'],
                            'image' => $diseaseInfo['image'],
                            'match_count' => 0,
                            'match_percentage' => 0,
                            'best_weighted_score' => 0,
                            'total_weighted_coverage' => 0,
                            'matched_rules' => []
                        ];
                    }
                    
                    $matchedDiseases[$diseaseId]['match_count']++;
                    $matchedDiseases[$diseaseId]['match_percentage'] = max(
                        $matchedDiseases[$diseaseId]['match_percentage'],
                        $matchPercentage
                    );
                    $matchedDiseases[$diseaseId]['best_weighted_score'] = max(
                        $matchedDiseases[$diseaseId]['best_weighted_score'],
                        $matchPercentage
                    );
                    $matchedDiseases[$diseaseId]['total_weighted_coverage'] += $matchPercentage;
                    $matchedDiseases[$diseaseId]['matched_rules'][] = [
                        'rule_id' => $ruleId,
                        'rule_code' => $rule['rule_code'],
                        'symptoms' => $rule['symptoms'],
                        'matched_symptom_ids' => $matchedSymptomIds,
                        'match_percentage' => round($matchPercentage, 2)
                    ];
                    
                    $matchedRules[] = $ruleId;
                    $usedRules[] = $rule;
                }
            }
        }
        
        // Filter out diseases with contradictory symptoms
        foreach ($matchedDiseases as $diseaseId => $disease) {
            $allMatchedSymptomIds = [];
            foreach ($disease['matched_rules'] as $rule) {
                $allMatchedSymptomIds = array_merge($allMatchedSymptomIds, $rule['matched_symptom_ids']);
            }
            $allMatchedSymptomIds = array_unique($allMatchedSymptomIds);
            
            $hasContradiction = false;
            foreach ($contradictionMap as $symptomId => $conflicts) {
                if (in_array($symptomId, $allMatchedSymptomIds)) {
                    foreach ($conflicts as $conflictId) {
                        if (in_array($conflictId, $allMatchedSymptomIds)) {
                            $hasContradiction = true;
                            break 2;
                        }
                    }
                }
            }
            
            if ($hasContradiction) {
                unset($matchedDiseases[$diseaseId]);
            }
        }
        
        // Urutkan berdasarkan weighted score, jumlah rule, dan cakupan total
        uasort($matchedDiseases, function($a, $b) {
            if ($a['best_weighted_score'] != $b['best_weighted_score']) {
                return $b['best_weighted_score'] <=> $a['best_weighted_score'];
            }
            if ($a['match_count'] != $b['match_count']) {
                return $b['match_count'] <=> $a['match_count'];
            }
            return $b['total_weighted_coverage'] <=> $a['total_weighted_coverage'];
        });
        
        // Tentukan diagnosis utama
        $primaryDiagnosis = !empty($matchedDiseases) ? reset($matchedDiseases) : null;
        
        // Differential diagnosis (penyakit lain yang mungkin)
        $differential = [];
        $count = 0;
        foreach ($matchedDiseases as $disease) {
            if ($count > 0) {
                $differential[] = $disease;
            }
            $count++;
            if ($count >= 5) break;
        }
        
        return [
            'primary_diagnosis' => $primaryDiagnosis,
            'all_diagnoses' => array_values($matchedDiseases),
            'differential_diagnosis' => $differential,
            'matched_rules' => $usedRules,
            'selected_symptoms' => $this->getSymptomNames($selectedSymptomIds),
            'anamnesis_detected_symptoms' => $this->getSymptomNames($anamnesisDetectedIds),
            'total_rules_checked' => count($this->rules),
            'total_rules_matched' => count($matchedRules)
        ];
    }
    
    /**
     * Build contradiction lookup map
     */
    private function buildContradictionMap() {
        $contradictionMap = [];
        foreach ($this->contradictions as $pair) {
            $a = $pair['symptom_id_a'];
            $b = $pair['symptom_id_b'];
            $contradictionMap[$a][] = $b;
            $contradictionMap[$b][] = $a;
        }
        return $contradictionMap;
    }
    
    /**
     * Dapatkan nama gejala dari ID
     */
    private function getSymptomNames($symptomIds) {
        $names = [];
        foreach ($this->symptoms as $symptom) {
            if (in_array($symptom['id'], $symptomIds)) {
                $names[] = [
                    'id' => $symptom['id'],
                    'name' => $symptom['symptom_name']
                ];
            }
        }
        return $names;
    }
    
    /**
     * Dapatkan semua gejala untuk form pemilihan
     */
    public function getAllSymptoms() {
        return $this->symptoms;
    }
    
    /**
     * Dapatkan gejala berdasarkan kategori
     */
    public function getSymptomsByCategory() {
        $grouped = [];
        foreach ($this->symptoms as $symptom) {
            $category = $symptom['category'] ?? 'umum';
            if (!isset($grouped[$category])) {
                $grouped[$category] = [];
            }
            $grouped[$category][] = $symptom;
        }
        return $grouped;
    }
    
    /**
     * Dapatkan semua penyakit
     */
    public function getAllDiseases() {
        return $this->diseases;
    }
    
    /**
     * Dapatkan detail penyakit berdasarkan ID
     */
    public function getDiseaseById($id) {
        $stmt = $this->db->prepare("SELECT * FROM diseases WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }
    
    /**
     * Dapatkan semua rules
     */
    public function getAllRules() {
        return $this->rules;
    }
    
    /**
     * Analisis teks anamnesis untuk mendeteksi gejala yang mungkin
     * Menggunakan keyword matching dengan prioritization untuk mengurangi false positive
     * @param string $anamnesis Teks keluhan pasien
     * @return array ID gejala yang terdeteksi dari anamnesis
     */
    private function analyzeAnamnesis($anamnesis) {
        $detectedSymptomIds = [];
        $text = strtolower($anamnesis);
        
        // Prioritaskan keyword yang lebih spesifik (multi-word) diproses duluan.
        // ID gejala merujuk pada tabel `symptoms` (G01=1 .. G47=47) di database.sql.
        $keywordMap = require __DIR__ . '/../../config/keywords.php';
        
        // Periksa keyword spesifik dulu (multi-word), baru keyword tunggal
        $sortedKeywords = array_keys($keywordMap);
        usort($sortedKeywords, function($a, $b) {
            return strlen($b) - strlen($a); // Longer first
        });
        
        foreach ($sortedKeywords as $keyword) {
            $symptomIds = $keywordMap[$keyword];
            if (strpos($text, $keyword) !== false) {
                foreach ($symptomIds as $symptomId) {
                    $symptomId = (int)$symptomId;
                    if (!in_array($symptomId, $detectedSymptomIds)) {
                        $detectedSymptomIds[] = $symptomId;
                    }
                }
            }
        }
        
        return $detectedSymptomIds;
    }
}
?>