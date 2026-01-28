<!-- ADD SECTION MODAL -->
<div class="modal fade" id="addSectionModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">

      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-plus-circle"></i> Add Section</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">

        <div id="sectionAlert"></div>

        <form id="addSectionForm">
            <input type="hidden" id="grade_level" name="grade_level">

            <label class="fw-bold mb-1">Grade Level</label>
            <input type="text" class="form-control mb-3" id="grade_level_display" readonly>

            <label class="fw-bold mb-1">Section Name</label>
            <input type="text" class="form-control mb-3" id="section_name" placeholder="Enter section name" required>
        </form>

      </div>

      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-success" id="saveSectionBtn">
            <i class="bi bi-check-circle"></i> Add Section
        </button>
      </div>

    </div>
  </div>
</div>
