<?php
$result = $_SESSION['submission_result'] ?? null;
unset($_SESSION['submission_result']);
$uploadError = $result && !$result['success'] ? $result['message'] : '';
$success = $result && $result['success'];
$draft = $result['draft'] ?? [];
?>

<div class="bg-white rounded-lg shadow p-6">
    <?php if ($success): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
        <span class="block sm:inline">Your grievance has been submitted successfully.</span>
    </div>
    <?php endif; ?>
    
    <?php if (!empty($uploadError)): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
        <span class="block sm:inline"><?= e($uploadError) ?></span>
        <?php if (!empty($result['reselect_image'])): ?>
        <p>For your privacy, the image was not retained. Select it again before submitting.</p>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <form method="POST" action="dashboard.php?tab=file-grievance" enctype="multipart/form-data" class="space-y-6">
        <?= csrfField() ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="space-y-2">
                <label for="category" class="block text-sm font-medium text-gray-700">Grievance Category *</label>
                <select id="category" name="category" required class="mt-1 block w-full pl-3 pr-10 py-2 text-base border border-gray-300 focus:outline-none focus:ring-blue-500 focus:border-blue-500 rounded-md">
                    <option value="">Select a category</option>
                    <option value="road" <?= ($draft['category'] ?? '') === 'road' ? 'selected' : '' ?>>Road Repair</option>
                    <option value="water" <?= ($draft['category'] ?? '') === 'water' ? 'selected' : '' ?>>Water Supply</option>
                    <option value="garbage" <?= ($draft['category'] ?? '') === 'garbage' ? 'selected' : '' ?>>Garbage Disposal</option>
                    <option value="transport" <?= ($draft['category'] ?? '') === 'transport' ? 'selected' : '' ?>>Public Transport</option>
                    <option value="other" <?= ($draft['category'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                </select>
            </div>

            <div class="space-y-2">
                <label for="location" class="block text-sm font-medium text-gray-700">Location *</label>
                <input type="text" id="location" name="location" required maxlength="255" value="<?= e($draft['location'] ?? '') ?>" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500" placeholder="Specific address or area">
            </div>
        </div>

        <div class="space-y-2">
            <label for="description" class="block text-sm font-medium text-gray-700">Description *</label>
            <textarea id="description" name="description" required maxlength="10000" rows="5" class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500" placeholder="Provide detailed information about your grievance"><?= e($draft['description'] ?? '') ?></textarea>
        </div>

        <div class="space-y-2">
            <label for="image" class="block text-sm font-medium text-gray-700">Upload Image (optional)</label>
            <div class="border-2 border-dashed border-gray-300 rounded-md p-4">
                <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/gif" aria-describedby="image-help" class="block w-full text-sm">
                <p id="image-help" class="mt-2 text-sm text-gray-600">Maximum 5 MB. JPEG, PNG or GIF.</p>
                <img id="image-preview" hidden alt="Selected evidence preview" class="max-h-40 mt-3 rounded">
            </div>
        </div>

        <div class="flex justify-end space-x-3">
            <button type="reset" class="py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                Reset
            </button>
            <button type="submit" name="submit_grievance" class="py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                Submit Grievance
            </button>
        </div>
    </form>
</div>