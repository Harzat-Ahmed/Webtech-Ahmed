function vetShowError(form, message){
    form.querySelector('.form-error').textContent = message;
    return message == "";
}

function validateCaseForm(form){
    if(form.querySelectorAll('input[name="symptoms[]"]:checked').length == 0){
        return vetShowError(form, "Select at least one symptom!");
    }
    if(form.description.value.trim().length < 10){
        return vetShowError(form, "Description needs at least 10 characters!");
    }
    return vetShowError(form, "");
}

function validateDiagnosisForm(form){
    if(form.recommendation.value.trim().length < 10){
        return vetShowError(form, "Recommendation needs at least 10 characters!");
    }
    return vetShowError(form, "");
}

function validatePrescriptionForm(form){
    if(Number(form.dose_qty.value) <= 0){
        return vetShowError(form, "Dose quantity must be above 0!");
    }
    return vetShowError(form, "");
}

function validateVisitForm(form){
    if(form.querySelectorAll('input[name="ponds[]"]:checked').length == 0){
        return vetShowError(form, "Select at least one pond!");
    }
    return vetShowError(form, "");
}

function validateWaterForm(form){
    if(form.next_test_date.value != "" && form.next_test_date.value < form.test_date.value){
        return vetShowError(form, "Next test date cannot be before the test date!");
    }
    return vetShowError(form, "");
}

function loadSpecies(pondSelect){
    let species = pondSelect.form.querySelector('.species-select');
    species.innerHTML = "";
    if(pondSelect.value == ""){
        species.add(new Option("Select pond first", ""));
        return;
    }
    let xhttp = new XMLHttpRequest();
    xhttp.onreadystatechange = function(){
        if(this.readyState == 4 && this.status == 200){
            let list = JSON.parse(this.responseText);
            species.innerHTML = "";
            for(let i = 0; i < list.length; i++){
                species.add(new Option(list[i].species_name, list[i].id));
            }
        }
    };
    xhttp.open("GET", "../controller/vetAjax.php?pond_id=" + encodeURIComponent(pondSelect.value), true);
    xhttp.send();
}

document.querySelectorAll('.pond-select').forEach(function(select){
    select.addEventListener('change', function(){ loadSpecies(select); });
    if(select.value != ""){
        loadSpecies(select);
    }
});
